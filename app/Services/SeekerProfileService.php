<?php

namespace App\Services;

use App\Entities\SeekerProfileEntity;
use App\Entities\UserEntity;
use App\Libraries\ApiException;
use App\Libraries\Bilingual;
use App\Models\CityModel;
use App\Models\SeekerProfileModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Manages job seeker profiles, completion percentage calculation, and media uploads.
 */
class SeekerProfileService
{
    private const EXTENDED_STRING_FIELDS = [
        'is_employed',
        'current_company',
        'current_title',
        'employment_from',
        'salary_currency',
        'notice_period',
        'industry',
        'department',
    ];

    private const EXTENDED_JSON_FIELDS = [
        'experience_history_json',
        'education_history_json',
        'certificates_json',
    ];

    private UserModel $userModel;
    private SeekerProfileModel $profileModel;
    private CityModel $cityModel;
    private FileUploadService $fileService;

    public function __construct(
        ?UserModel $userModel = null,
        ?SeekerProfileModel $profileModel = null,
        ?CityModel $cityModel = null,
        ?FileUploadService $fileService = null
    ) {
        $this->userModel    = $userModel ?? model(UserModel::class);
        $this->profileModel = $profileModel ?? model(SeekerProfileModel::class);
        $this->cityModel    = $cityModel ?? model(CityModel::class);
        $this->fileService  = $fileService ?? new FileUploadService();
    }

    /**
     * Fetch (or initialize) the seeker's complete profile payload.
     *
     * @return array<string, mixed>
     */
    public function getProfile(int $userId): array
    {
        $user    = $this->requireUser($userId);
        $profile = $this->findOrCreateProfile($userId);

        return $this->formatProfile($user, $profile);
    }

    /**
     * Update user and seeker profile fields, recalculating completion percent.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function updateProfile(int $userId, array $input): array
    {
        $user    = $this->requireUser($userId);
        $profile = $this->findOrCreateProfile($userId);

        $userUpdates = [];
        if (array_key_exists('name', $input)) {
            $name                = trim((string) $input['name']);
            $userUpdates['name'] = $name !== '' ? $name : null;
        }

        if (array_key_exists('phone', $input)) {
            $phone = trim((string) $input['phone']);
            if ($phone !== '') {
                $conflict = $this->userModel
                    ->where('phone', $phone)
                    ->where('id !=', $userId)
                    ->first();
                if ($conflict !== null) {
                    throw new ApiException(Bilingual::msg('phone_in_use'), 422);
                }
                $userUpdates['phone'] = $phone;
            } else {
                $userUpdates['phone'] = null;
            }
        }

        if ($userUpdates !== []) {
            $this->userModel->update($userId, $userUpdates);
            $user = $this->requireUser($userId);
        }

        $profileUpdates = [];
        $dbUpdates      = [];

        if (array_key_exists('city_id', $input)) {
            $cityId = $input['city_id'] !== null && $input['city_id'] !== '' ? (int) $input['city_id'] : null;
            if ($cityId !== null) {
                $city = $this->cityModel->where('id', $cityId)->where('is_active', 1)->first();
                if ($city === null) {
                    throw new ApiException(Bilingual::msg('city_not_found'), 422);
                }
            }
            $profileUpdates['city_id'] = $cityId;
            $dbUpdates['city_id']      = $cityId;
        }

        foreach (array_merge(['gender', 'dob', 'education', 'about'], self::EXTENDED_STRING_FIELDS) as $strField) {
            if (array_key_exists($strField, $input)) {
                $val                        = trim((string) $input[$strField]);
                $normalized                 = $val !== '' ? $val : null;
                $profileUpdates[$strField]  = $normalized;
                $dbUpdates[$strField]       = $normalized;
            }
        }

        foreach (self::EXTENDED_JSON_FIELDS as $jsonField) {
            if (array_key_exists($jsonField, $input)) {
                $raw = $input[$jsonField];
                if (is_array($raw)) {
                    $encoded = json_encode($raw, JSON_UNESCAPED_UNICODE);
                } elseif (is_string($raw) && trim($raw) !== '') {
                    $decoded = json_decode($raw, true);
                    $encoded = is_array($decoded) ? json_encode($decoded, JSON_UNESCAPED_UNICODE) : null;
                } else {
                    $encoded = null;
                }
                $profileUpdates[$jsonField] = $encoded;
                $dbUpdates[$jsonField]      = $encoded;
            }
        }

        if (array_key_exists('experience_years', $input)) {
            $exp = $input['experience_years'] !== '' && $input['experience_years'] !== null
                ? round((float) $input['experience_years'], 1)
                : 0.0;
            $profileUpdates['experience_years'] = $exp;
            $dbUpdates['experience_years']      = $exp;
        }

        if (array_key_exists('expected_salary', $input)) {
            $sal = $input['expected_salary'] !== '' && $input['expected_salary'] !== null
                ? (int) $input['expected_salary']
                : null;
            $profileUpdates['expected_salary'] = $sal;
            $dbUpdates['expected_salary']      = $sal;
        }

        if (array_key_exists('skills', $input)) {
            $skills                   = $this->normalizeStringList($input['skills']);
            $profileUpdates['skills'] = $skills;
            $dbUpdates['skills']      = json_encode($skills, JSON_UNESCAPED_UNICODE);
        }

        if (array_key_exists('languages', $input)) {
            $languages                   = $this->normalizeStringList($input['languages']);
            $profileUpdates['languages'] = $languages;
            $dbUpdates['languages']      = json_encode($languages, JSON_UNESCAPED_UNICODE);
        }

        if ($profileUpdates !== []) {
            $profile->fill($profileUpdates);
        }

        $dbUpdates['profile_complete_percent'] = $this->calculateCompletion($user, $profile);
        $this->profileModel->update($userId, $dbUpdates);

        return $this->formatProfile($user, $this->findOrCreateProfile($userId));
    }

    /**
     * Upload/replace the seeker's profile photo and recalculate completion percent.
     *
     * @return array<string, mixed>
     */
    public function updatePhoto(int $userId, ?UploadedFile $file): array
    {
        $user    = $this->requireUser($userId);
        $profile = $this->findOrCreateProfile($userId);

        $newPath = $this->fileService->uploadImage($file, 'seekers/photos', FileUploadService::MAX_PHOTO_BYTES);
        $oldPath = $profile->photo;

        $profile->photo = $newPath;
        $percent        = $this->calculateCompletion($user, $profile);

        $this->profileModel->update($userId, [
            'photo'                    => $newPath,
            'profile_complete_percent' => $percent,
        ]);

        if (! empty($oldPath) && $oldPath !== $newPath) {
            $this->fileService->deleteProtectedFile($oldPath);
        }

        return $this->formatProfile($user, $this->findOrCreateProfile($userId));
    }

    /**
     * Upload/replace the seeker's resume and recalculate completion percent.
     *
     * @return array<string, mixed>
     */
    public function updateResume(int $userId, ?UploadedFile $file): array
    {
        $user    = $this->requireUser($userId);
        $profile = $this->findOrCreateProfile($userId);

        $newPath = $this->fileService->uploadResume($file, 'seekers/resumes', FileUploadService::MAX_RESUME_BYTES);
        $oldPath = $profile->resume_path;

        $profile->resume_path = $newPath;
        $percent              = $this->calculateCompletion($user, $profile);

        $this->profileModel->update($userId, [
            'resume_path'              => $newPath,
            'profile_complete_percent' => $percent,
        ]);

        if (! empty($oldPath) && $oldPath !== $newPath) {
            $this->fileService->deleteProtectedFile($oldPath);
        }

        return $this->formatProfile($user, $this->findOrCreateProfile($userId));
    }

    /**
     * Calculate profile completion percentage (0-100) across 10 key checkpoints (10% each).
     */
    public function calculateCompletion(UserEntity $user, SeekerProfileEntity $profile): int
    {
        $skills = is_array($profile->skills) ? $profile->skills : [];

        $checkpoints = [
            trim((string) ($user->name ?? '')) !== '',
            trim((string) ($user->phone ?? '')) !== '',
            trim((string) ($profile->gender ?? '')) !== '',
            trim((string) ($profile->dob ?? '')) !== '',
            $profile->city_id !== null && (int) $profile->city_id > 0,
            trim((string) ($profile->education ?? '')) !== '',
            $profile->expected_salary !== null && (int) $profile->expected_salary > 0,
            count($skills) > 0,
            trim((string) ($profile->photo ?? '')) !== '',
            trim((string) ($profile->resume_path ?? '')) !== '',
        ];

        $completed = count(array_filter($checkpoints));

        return (int) min(100, $completed * 10);
    }

    private function requireUser(int $userId): UserEntity
    {
        $user = $this->userModel->find($userId);
        if (! $user instanceof UserEntity) {
            throw new ApiException('User not found.', 404);
        }

        return $user;
    }

    private function findOrCreateProfile(int $userId): SeekerProfileEntity
    {
        $profile = $this->profileModel->find($userId);
        if ($profile instanceof SeekerProfileEntity) {
            return $profile;
        }

        $this->profileModel->insert([
            'user_id'                  => $userId,
            'experience_years'         => 0.0,
            'profile_complete_percent' => 0,
        ]);

        return $this->profileModel->find($userId);
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    private function normalizeStringList(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw     = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        if (! is_array($raw)) {
            return [];
        }

        $cleaned = [];
        foreach ($raw as $item) {
            $val = trim((string) $item);
            if ($val !== '' && ! in_array($val, $cleaned, true)) {
                $cleaned[] = $val;
            }
        }

        return $cleaned;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfile(UserEntity $user, SeekerProfileEntity $profile): array
    {
        $city = null;
        if ($profile->city_id !== null) {
            $cityRow = $this->cityModel->find($profile->city_id);
            if (is_array($cityRow)) {
                $city = [
                    'id'    => (int) $cityRow['id'],
                    'name'  => $cityRow['name'],
                    'state' => $cityRow['state'],
                ];
            }
        }

        $data = [
            'user_id'                  => (int) $user->id,
            'name'                     => $user->name,
            'email'                    => $user->email,
            'phone'                    => $user->phone,
            'gender'                   => $profile->gender,
            'dob'                      => $profile->dob,
            'city_id'                  => $profile->city_id,
            'city'                     => $city,
            'education'                => $profile->education,
            'experience_years'         => (float) ($profile->experience_years ?? 0.0),
            'expected_salary'          => $profile->expected_salary,
            'skills'                   => $profile->skills ?? [],
            'languages'                => $profile->languages ?? [],
            'about'                    => $profile->about,
            'has_photo'                => ! empty($profile->photo),
            'has_resume'               => ! empty($profile->resume_path),
            'photo_url'                => ! empty($profile->photo) ? '/api/v1/seeker/photo' : null,
            'resume_url'               => ! empty($profile->resume_path) ? '/api/v1/seeker/resume' : null,
            'profile_complete_percent' => (int) ($profile->profile_complete_percent ?? 0),
        ];

        $rawAttrs = $profile->toRawArray();
        foreach (self::EXTENDED_STRING_FIELDS as $field) {
            $data[$field] = $rawAttrs[$field] ?? null;
        }
        foreach (self::EXTENDED_JSON_FIELDS as $field) {
            $rawVal = $rawAttrs[$field] ?? null;
            if (is_string($rawVal) && trim($rawVal) !== '') {
                $decoded = json_decode($rawVal, true);
                $data[$field] = is_array($decoded) ? $decoded : [];
            } elseif (is_array($rawVal)) {
                $data[$field] = $rawVal;
            } else {
                $data[$field] = [];
            }
        }

        return $data;
    }
}
