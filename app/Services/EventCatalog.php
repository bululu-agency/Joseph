<?php

declare(strict_types=1);

namespace Joseph\Services;

/**
 * Every event the app can emit, grouped for the webhook UI. This is the
 * single source of truth: the webhook form, validation, and the OpenAPI
 * spec all read from here. Event names (the keys) are never translated;
 * group labels and descriptions follow the active locale.
 */
final class EventCatalog
{
    /**
     * @param bool $includeProjectCreated false for per-project webhooks (cannot fire for an existing project)
     * @param bool $includeCrm            false to drop the CRM group
     * @return array<string, array<string, string>> group label => [event => description]
     */
    public static function groups(bool $includeProjectCreated = true, bool $includeCrm = true): array
    {
        $projects = [
            'project.created' => t('events.project_created'),
            'project.updated' => t('events.project_updated'),
            'project.archived' => t('events.project_archived'),
            'project.unarchived' => t('events.project_unarchived'),
            'project.deleted' => t('events.project_deleted'),
        ];
        if (!$includeProjectCreated) {
            unset($projects['project.created']);
        }

        $groups = [
            t('events.group.tasks') => [
                'task.created' => t('events.task_created'),
                'task.updated' => t('events.task_updated'),
                'task.moved' => t('events.task_moved'),
                'task.assigned' => t('events.task_assigned'),
                'task.deleted' => t('events.task_deleted'),
                'task.property_changed' => t('events.task_property_changed'),
                'comment.added' => t('events.comment_added'),
            ],
            t('events.group.columns') => [
                'column.created' => t('events.column_created'),
                'column.updated' => t('events.column_updated'),
                'column.deleted' => t('events.column_deleted'),
                'column.wip_reached' => t('events.column_wip_reached'),
                'column.wip_exceeded' => t('events.column_wip_exceeded'),
            ],
            t('events.group.projects') => $projects,
        ];

        if ($includeCrm) {
            $groups[t('events.group.crm')] = [
                'deal.won' => t('events.deal_won'),
                'deal.lost' => t('events.deal_lost'),
                'crm.contact_created' => t('events.crm_contact_created'),
                'crm.contact_updated' => t('events.crm_contact_updated'),
                'crm.interaction_logged' => t('events.crm_interaction_logged'),
            ];
        }

        return $groups;
    }

    /** @return list<string> raw event names, locale-independent */
    public static function names(): array
    {
        $names = [];
        foreach (self::groups() as $events) {
            array_push($names, ...array_keys($events));
        }
        return $names;
    }
}
