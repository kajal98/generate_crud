<?php

use Illuminate\Support\Facades\Http;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

/*
| Helpers used by the published admin panel. Every function is prefixed with
| crud_ so it cannot clash with the application's own global functions.
*/

if (! function_exists('crud_send_sms')) {
    /**
     * Send an SMS through msg91 using config('crud.sms').
     */
    function crud_send_sms(string $message, ?string $mobile_number): bool
    {
        $auth_key = config('crud.sms.msg91_auth_key');
        if (empty($auth_key) || empty($mobile_number)) {
            return false;
        }

        $response = Http::timeout(30)->get('https://api.msg91.com/api/sendhttp.php', [
            'sender' => config('crud.sms.msg91_sender'),
            'route' => 4,
            'authkey' => $auth_key,
            'country' => 91,
            'mobiles' => $mobile_number,
            'message' => $message,
        ]);

        return $response->successful();
    }
}

if (! function_exists('crud_resize_image')) {
    function crud_resize_image(string $path, int $width, int $height): void
    {
        ImageManager::usingDriver(GdDriver::class)
            ->decodePath($path)
            ->resize($width, $height)
            ->save($path);
    }
}

if (! function_exists('crud_upload_tmp_path')) {
    function crud_upload_tmp_path(?string $file): string
    {
        return public_path("tmp/$file");
    }
}

if (! function_exists('crud_upload_tmp_url')) {
    function crud_upload_tmp_url(?string $file): string
    {
        return asset("tmp/$file");
    }
}

if (! function_exists('crud_upload_path')) {
    /**
     * @param  string|array<int, string>|false  $variation
     */
    function crud_upload_path(string $file, string $model, string|array|false $variation = false, ?bool $relative = null): string
    {
        $use_aws = is_null($relative) ? (bool) config('crud.uploads.s3') : $relative;
        $folder = '/uploads/'.(empty($variation) || $variation === 'original' || is_array($variation) ? $model : "{$model}-{$variation}");

        if (! $use_aws && ! file_exists(public_path().$folder)) {
            @mkdir(public_path().$folder, 0755, true);
        }

        return ($use_aws ? '' : public_path())."$folder/$file";
    }
}

if (! function_exists('crud_upload_url')) {
    function crud_upload_url(?string $file, string $model, string|false $variation = false): string|false
    {
        if (empty($file)) {
            return false;
        }

        $folder = '/uploads/'.(empty($variation) || $variation === 'original' ? $model : "{$model}-{$variation}");

        return config('crud.uploads.s3') ? config('crud.uploads.s3_url')."$folder/$file" : asset("$folder/$file");
    }
}

if (! function_exists('crud_upload_move')) {
    /**
     * Copy an uploaded file from public/tmp into its upload folder.
     * crud.uploads.s3 = true requires the optional aws/aws-sdk-php-laravel package.
     */
    function crud_upload_move(string $file, string $model, string|false $variation = false, string|false $source = false): void
    {
        $source = $source ?: crud_upload_tmp_path($file);
        $target = crud_upload_path($file, $model, $variation);

        if (config('crud.uploads.s3')) {
            AWS::createClient('s3')->putObject([
                'Bucket' => config('crud.uploads.s3_bucket'),
                'Key' => $target,
                'SourceFile' => $source,
                'ACL' => 'public-read',
            ]);
        } else {
            copy($source, $target);
        }
    }
}

if (! function_exists('crud_upload_delete')) {
    /**
     * @param  array<int, string>|false  $variations
     */
    function crud_upload_delete(?string $file, string $model, array|false $variations = false): bool
    {
        if (empty($file)) {
            return false;
        }

        if (is_array($variations)) {
            foreach ($variations as $variation) {
                @unlink(crud_upload_path($file, $model, $variation, false));
            }
        }

        if (config('crud.uploads.s3')) {
            AWS::createClient('s3')->deleteObject([
                'Bucket' => config('crud.uploads.s3_bucket'),
                'Key' => crud_upload_path($file, $model, $variations, true),
            ]);
        }

        return true;
    }
}
