<?php

namespace Config;

use App\Libraries\AuthContext;
use App\Libraries\FcmClient;
use App\Libraries\FcmClientInterface;
use App\Libraries\RazorpayGateway;
use App\Libraries\RazorpayGatewayInterface;
use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 */
class Services extends BaseService
{
    public static function authContext(bool $getShared = true): AuthContext
    {
        if ($getShared) {
            return static::getSharedInstance('authContext');
        }

        return new AuthContext();
    }

    public static function razorpayGateway(bool $getShared = true): RazorpayGatewayInterface
    {
        if ($getShared) {
            return static::getSharedInstance('razorpayGateway');
        }

        return new RazorpayGateway();
    }

    public static function fcmClient(bool $getShared = true): FcmClientInterface
    {
        if ($getShared) {
            return static::getSharedInstance('fcmClient');
        }

        return new FcmClient();
    }
}
