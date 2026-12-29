<?php
/**
 * OpenFrame — Lightweight Event System
 * -------------------------------------
 * In-process listeners registered with workflow_on() are fired synchronously
 * by business_event(). Matching workflow_triggers are enqueued as durable
 * rows in workflow_events for processing by cron (wf_process_event_queue).
 *
 * Standard events:
 *   business.record.created | updated | deleted
 *   workflow.started | workflow.step.completed | workflow.completed |
 *   workflow.approved | workflow.rejected | workflow.cancelled
 *   task.assigned | task.completed
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Registered in-process listeners (persist only for the request).
 *
 * @var array<string,array<callable>>
 */
$GLOBALS['of_event_listeners'] = array();

/**
 * Register a listener for an event.
 *
 *   workflow_on('business.record.created', function ($context) { ... });
 *
 * @param string   $event
 * @param callable $listener  receives the context array
 * @return void
 */
function workflow_on($event, callable $listener)
{
    if (!isset($GLOBALS['of_event_listeners'][$event])) {
        $GLOBALS['of_event_listeners'][$event] = array();
    }
    $GLOBALS['of_event_listeners'][$event][] = $listener;
}

/**
 * Fire an event: runs registered listeners synchronously and enqueues
 * matching workflow triggers for cron processing.
 *
 * @param string $event
 * @param array  $context
 * @return void
 */
function business_event($event, array $context = array())
{
    // 1. In-process listeners
    if (isset($GLOBALS['of_event_listeners'][$event])) {
        foreach ($GLOBALS['of_event_listeners'][$event] as $listener) {
            call_user_func($listener, $context);
        }
    }

    // 2. Durable trigger queue
    if (function_exists('workflow_triggers_for_event')) {
        $triggers = workflow_triggers_for_event($event);
        foreach ($triggers as $trigger) {
            db_insert('workflow_events', array(
                'event'      => $event,
                'payload'    => json_encode(array(
                    'trigger_id' => (int) $trigger['id'],
                    'workflow_id' => (int) $trigger['workflow_id'],
                    'context'     => $context,
                ), JSON_UNESCAPED_UNICODE),
                'status'     => 'pending',
                'attempts'   => 0,
                'created_at' => now(),
            ));
        }
    }
}
