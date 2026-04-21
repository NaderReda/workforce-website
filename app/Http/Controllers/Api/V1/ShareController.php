<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;

class ShareController extends Controller
{
    public function worker(WorkerProfile $worker): JsonResponse
    {
        $name = $worker->user->name;
        $url = rtrim(config('app.url'), '/').'/workers/'.$worker->id;
        $text = urlencode("View {$name} on WorkForce - {$url}");

        return response()->json([
            'status' => true,
            'whatsapp' => "https://wa.me/?text={$text}",
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($url),
            'twitter' => "https://twitter.com/intent/tweet?text={$text}",
            'telegram' => 'https://t.me/share/url?url='.urlencode($url)."&text={$text}",
            'copy_link' => $url,
        ]);
    }

    public function job(Job $job): JsonResponse
    {
        $url = rtrim(config('app.url'), '/').'/jobs/'.$job->id;
        $text = urlencode("Open job: {$job->title} - Budget {$job->budget}$ - {$url}");

        return response()->json([
            'status' => true,
            'whatsapp' => "https://wa.me/?text={$text}",
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($url),
            'twitter' => "https://twitter.com/intent/tweet?text={$text}",
            'telegram' => 'https://t.me/share/url?url='.urlencode($url),
            'copy_link' => $url,
        ]);
    }
}
