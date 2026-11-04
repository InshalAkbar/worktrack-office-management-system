<?php

namespace App\Providers;

use App\Models\Task;
use Illuminate\Support\Facades\Schema; // <--- Added Schema Facade
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Set default string length for database migrations
        Schema::defaultStringLength(191); // <--- Added defaultStringLength

        // View composer: gives the notification list ($navAlerts) to the main layout,
        // so every page can show the bell icon without repeating this code in each controller.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            if (! $user) {
                return;
            }

            $alerts = [];

            if ($user->isEmployee()) {
                // Tasks that are overdue or due within 24 hours
                $due = Task::visibleTo($user)->where('status', '!=', 'Completed')
                    ->where('deadline', '<', now()->addDay())->orderBy('deadline')->take(5)->get();

                foreach ($due as $task) {
                    $late = $task->deadline->isPast();
                    $alerts[] = [
                        'title' => $task->title,
                        'text'  => ($late ? 'Overdue - ' : 'Due ').$task->deadline->diffForHumans(),
                        'url'   => route('tasks.show', $task->id),
                        'icon'  => $late ? 'bi-alarm-fill' : 'bi-hourglass-split',
                        'tone'  => $late ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis',
                    ];
                }

                // Tasks the manager sent back with a note
                $sentBack = Task::visibleTo($user)->where('status', 'In Progress')->whereNotNull('rejection_note')->take(3)->get();

                foreach ($sentBack as $task) {
                    $alerts[] = [
                        'title' => $task->title,
                        'text'  => 'Sent back: '.\Illuminate\Support\Str::limit($task->rejection_note, 40),
                        'url'   => route('tasks.show', $task->id),
                        'icon'  => 'bi-arrow-counterclockwise',
                        'tone'  => 'bg-warning-subtle text-warning-emphasis',
                    ];
                }
            } else {
                // Manager / Admin: work waiting for approval
                $waiting = Task::with('assignee')->visibleTo($user)->where('status', 'Waiting for Approval')
                    ->where('assigned_to', '!=', $user->id)->latest('updated_at')->take(4)->get();

                foreach ($waiting as $task) {
                    $alerts[] = [
                        'title' => $task->title,
                        'text'  => $task->assignee->name.' finished this task - please review',
                        'url'   => route('tasks.show', $task->id),
                        'icon'  => 'bi-patch-check-fill',
                        'tone'  => 'bg-success-subtle text-success',
                    ];
                }

                // And overdue tasks
                $overdue = Task::with('assignee')->visibleTo($user)->where('status', '!=', 'Completed')
                    ->where('deadline', '<', now())->orderBy('deadline')->take(4)->get();

                foreach ($overdue as $task) {
                    $alerts[] = [
                        'title' => $task->title,
                        'text'  => 'Overdue '.$task->deadline->diffForHumans().' - '.$task->assignee->name,
                        'url'   => route('tasks.show', $task->id),
                        'icon'  => 'bi-alarm-fill',
                        'tone'  => 'bg-danger-subtle text-danger',
                    ];
                }
            }

            $view->with('navAlerts', array_slice($alerts, 0, 8));
        });
    }
}