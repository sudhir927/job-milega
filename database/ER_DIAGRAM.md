# JobSathi Database ER Diagram (MySQL 8 - utf8mb4)

```text
+-------------------+       1:1       +---------------------+       N:1       +-------------+
|       users       |<--------------->|   seeker_profiles   |---------------->|   cities    |
+-------------------+                 +---------------------+                 +-------------+
| PK id             |                 | PK,FK user_id       |                 | PK id       |
|    role           |                 | FK    city_id       |                 |    name     |
|    name           |                 |       gender        |                 |    state    |
| UQ phone          |                 |       dob           |                 |    is_active|
|    email          |                 |       education     |                 +-------------+
|    password       |                 |       exp_years     |                        ^
|    status         |                 |       expected_sal  |                        | N:1
|    last_login_at  |                 |       skills (JSON) |                        |
+-------------------+                 |       languages     |                 +-------------+
   |   |   |   |   |                  |       resume_path   |                 |  companies  |
   |   |   |   |   |                  |       photo         |                 +-------------+
   |   |   |   |   |                  |       complete_%    |   1:N           | PK id       |
   |   |   |   |   +--------------------------------------------------------->| FK user_id  |
   |   |   |   |                      +---------------------+                 | FK city_id  |
   |   |   |   |                                                              |    name     |
   |   |   |   |                                                              |    is_verif |
   |   |   |   |                                                              +-------------+
   |   |   |   |                                                                     | 1:N
   |   |   |   v 1:N                                                                 v
   |   |   |  +-------------------+       N:1       +-------------+           +-------------+
   |   |   |  |   subscriptions   |---------------->|    plans    |           |    jobs     |
   |   |   |  +-------------------+                 +-------------+           +-------------+
   |   |   |  | PK id             |                 | PK id       |           | PK id       |
   |   |   |  | FK user_id        |                 |    name     |           | FK company  |
   |   |   |  | FK plan_id        |                 |    for_role |           | FK employer |
   |   |   |  |    start/end_date |                 |    price    |           | FK category |<--- categories
   |   |   |  |    jobs/unlocks   |                 |    duration |           | FK city_id  |<--- cities
   |   |   |  |    status         |                 |    limits   |           |    title    |
   |   |   |  +-------------------+                 +-------------+           |    slug     |
   |   |   |                                               ^                  |    status   |
   |   |   |                                               | N:1              |    FULLTEXT |
   |   |   |  +-------------------+                        |                  +-------------+
   |   |   +->|     payments      |------------------------+                     |   |   |
   |   |      +-------------------+                                              |   |   |
   |   |      | PK id             |                                              |   |   |
   |   |      | FK user_id        |                                              |   |   |
   |   |      | FK plan_id        |      +--------------------+                  |   |   |
   |   |      | UQ rzp_order_id   |<---->|  job_applications  |<-----------------+   |   |
   |   |      |    rzp_payment_id |  N:1 | PK id              |                      |   |
   |   |      |    amount, status |      | UQ (job_id,seeker) |                      |   |
   |   |      +-------------------+      +--------------------+                      |   |
   |   |                                                                             |   |
   |   |      +--------------------+     +--------------------+                      |   |
   |   +----->|  contact_unlocks   |     |     saved_jobs     |<---------------------+   |
   |   |      +--------------------+     +--------------------+                          |
   |   |      | PK id              |     | PK id              |                          |
   |   |      | FK employer_id     |     | UQ (seeker,job_id) |                          |
   |   |      | FK seeker_id       |     +--------------------+                          |
   |   |      | FK job_id (NULL)   |                                                     |
   |   |      +--------------------+     +--------------------+                          |
   |   |                                 |      reports       |<-------------------------+
   |   +-------------------------------->| PK id              |
   |                                     | FK reporter_id     |
   |                                     | FK job_id          |
   |                                     +--------------------+
   |
   |---> notifications   (1:N, user_id)
   |---> device_tokens   (1:N, user_id, UQ fcm_token)
   |---> refresh_tokens  (1:N, user_id, UQ token_hash)
   |---> admin_logs      (1:N, admin_id)

Standalone / Config Tables:
- otp_requests (id, email, phone, otp_hash, expires_at, attempts, verified)
- banners      (id, title, image, link, is_active, sort_order)
- settings     (PK key, value)
```

## Key Indexes & Relationships Summary
- `users`: UNIQUE(`phone`), UNIQUE(`email`), INDEX(`role`), INDEX(`status`)
- `otp_requests`: INDEX(`email`), INDEX(`phone`)
- `refresh_tokens`: UNIQUE(`token_hash`), INDEX(`user_id`)
- `jobs`: INDEX(`slug`), COMPOSITE INDEX `idx_search` (`status`, `city_id`, `category_id`, `created_at`), FULLTEXT `ft_title_desc` (`title`, `description`)
- `job_applications`: UNIQUE(`job_id`, `seeker_id`), INDEX(`seeker_id`, `status`)
- `saved_jobs`: UNIQUE(`seeker_id`, `job_id`)
- `contact_unlocks`: UNIQUE(`employer_id`, `seeker_id`)
- `payments`: UNIQUE(`razorpay_order_id`), INDEX(`user_id`, `status`)
- `notifications`: INDEX(`user_id`, `is_read`)
- `device_tokens`: UNIQUE(`fcm_token`), INDEX(`user_id`)
