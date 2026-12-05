<?php

namespace KajalPandya\LaravelCrud\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use KajalPandya\LaravelCrud\Tests\TestCase;

class HelpersTest extends TestCase
{
    public function test_only_prefixed_helpers_are_defined(): void
    {
        foreach (['send_message', 'upload_path', 'upload_url', 'upload_move', 'upload_delete', 'upload_tmp_path', 'upload_tmp_url', 'register_time_zone', 'get_phone_code', 'price_dropdown', 'get_timezone'] as $old) {
            $this->assertFalse(function_exists($old), "$old() should no longer be defined");
        }

        foreach (['crud_send_sms', 'crud_resize_image', 'crud_upload_path', 'crud_upload_url', 'crud_upload_move', 'crud_upload_delete', 'crud_upload_tmp_path', 'crud_upload_tmp_url'] as $new) {
            $this->assertTrue(function_exists($new), "$new() should be defined");
        }
    }

    public function test_stubs_do_not_call_unprefixed_helpers(): void
    {
        $pattern = '/(?<![\w>$:])(send_message|upload_path|upload_url|upload_move|upload_delete|upload_tmp_path|upload_tmp_url)\(/';

        foreach (File::allFiles(dirname(__DIR__, 2).'/stubs') as $file) {
            $this->assertDoesNotMatchRegularExpression($pattern, $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_upload_paths_and_urls(): void
    {
        $this->assertSame(public_path('tmp/a.jpg'), crud_upload_tmp_path('a.jpg'));
        $this->assertSame(public_path('/uploads/blog/a.jpg'), crud_upload_path('a.jpg', 'blog'));
        $this->assertSame(public_path('/uploads/blog-thumb/a.jpg'), crud_upload_path('a.jpg', 'blog', 'thumb'));
        $this->assertSame(asset('/uploads/blog-thumb/a.jpg'), crud_upload_url('a.jpg', 'blog', 'thumb'));
        $this->assertFalse(crud_upload_url(null, 'blog'));
    }

    public function test_upload_move_copies_and_delete_removes_variations(): void
    {
        File::ensureDirectoryExists(public_path('tmp'));
        File::put(crud_upload_tmp_path('move-test.txt'), 'x');

        crud_upload_move('move-test.txt', 'helpers-test');
        crud_upload_move('move-test.txt', 'helpers-test', 'thumb');

        $this->assertFileExists(crud_upload_path('move-test.txt', 'helpers-test'));
        $this->assertFileExists(crud_upload_path('move-test.txt', 'helpers-test', 'thumb'));

        crud_upload_delete('move-test.txt', 'helpers-test', ['original', 'thumb']);

        $this->assertFileDoesNotExist(crud_upload_path('move-test.txt', 'helpers-test'));
        $this->assertFileDoesNotExist(crud_upload_path('move-test.txt', 'helpers-test', 'thumb'));
    }

    public function test_send_sms_needs_a_key_and_calls_msg91(): void
    {
        Http::fake(['api.msg91.com/*' => Http::response('ok')]);

        $this->assertFalse(crud_send_sms('hi', '9999999999'));
        Http::assertNothingSent();

        config(['crud.sms.msg91_auth_key' => 'test-key']);

        $this->assertTrue(crud_send_sms('hi', '9999999999'));
        $this->assertFalse(crud_send_sms('hi', null));
        Http::assertSentCount(1);
    }
}
