<?php

declare(strict_types=1);

namespace App\Features\FriendList;

use Tempest\DateTime\DateTime;

final class RelativeTime
{
    public static function format(DateTime $date): string
    {
        $seconds = DateTime::now()->getTimestamp()->getSeconds() - $date->getTimestamp()->getSeconds();

        if ($seconds < 60) {
            return 'just now';
        }

        $minutes = intdiv($seconds, 60);

        if ($minutes < 60) {
            return $minutes === 1 ? '1 minute ago' : "{$minutes} minutes ago";
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return $hours === 1 ? '1 hour ago' : "{$hours} hours ago";
        }

        $days = intdiv($hours, 24);

        if ($days < 7) {
            return $days === 1 ? '1 day ago' : "{$days} days ago";
        }

        $weeks = intdiv($days, 7);

        if ($weeks < 5) {
            return $weeks === 1 ? '1 week ago' : "{$weeks} weeks ago";
        }

        $months = intdiv($days, 30);

        if ($months < 12) {
            return $months === 1 ? '1 month ago' : "{$months} months ago";
        }

        $years = intdiv($days, 365);

        return $years === 1 ? '1 year ago' : "{$years} years ago";
    }
}
