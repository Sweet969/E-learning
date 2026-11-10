<?php

namespace App\Observers;

use App\Models\ForumDiskusi;
use App\Services\NotifikasiService;

class ForumDiskusiObserver
{
    public function created(ForumDiskusi $forum): void
    {
        try {
            if ($forum->isTopik()) {
                app(NotifikasiService::class)->notifyForumTopik($forum);
            } else {
                app(NotifikasiService::class)->notifyForumReply($forum);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
