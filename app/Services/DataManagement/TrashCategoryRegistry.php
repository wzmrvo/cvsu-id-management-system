<?php

namespace App\Services\DataManagement;

use App\Services\DataManagement\Categories\AccountsCategory;
use App\Services\DataManagement\Categories\ActivityLogCategory;
use App\Services\DataManagement\Categories\ApplicationsCategory;
use App\Services\DataManagement\Categories\MessagesCategory;
use App\Services\DataManagement\Categories\NotificationsCategory;
use App\Services\DataManagement\Categories\PhotosFilesCategory;
use App\Services\DataManagement\Categories\RequestsCategory;
use App\Services\DataManagement\Categories\StudentRecordsCategory;
use App\Services\DataManagement\Categories\UpkeepCategory;
use InvalidArgumentException;

class TrashCategoryRegistry
{
    /**
     * @var array<string, TrashCategory>
     */
    private array $categories = [];

    public function __construct(
        AccountsCategory $accounts,
        ApplicationsCategory $applications,
        PhotosFilesCategory $photosFiles,
        StudentRecordsCategory $studentRecords,
        MessagesCategory $messages,
        NotificationsCategory $notifications,
        RequestsCategory $requests,
        ActivityLogCategory $activityLog,
        UpkeepCategory $upkeep,
    ) {
        foreach ([
            $accounts,
            $applications,
            $photosFiles,
            $studentRecords,
            $messages,
            $notifications,
            $requests,
            $activityLog,
            $upkeep,
        ] as $category) {
            $this->categories[$category->key()] = $category;
        }
    }

    public function get(string $key): TrashCategory
    {
        if (! isset($this->categories[$key])) {
            throw new InvalidArgumentException("Unknown data management category [{$key}].");
        }

        return $this->categories[$key];
    }

    /**
     * @return array<string, TrashCategory>
     */
    public function all(): array
    {
        return $this->categories;
    }
}
