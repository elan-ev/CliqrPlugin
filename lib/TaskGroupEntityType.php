<?php

namespace Cliqr;

enum TaskGroupEntityType: string
{
    case TaskGroup = 'task_group';
    case Test = 'test';
    case Task = 'task';

    public function modelClass(): string
    {
        return match ($this) {
            self::TaskGroup => DB\Assignment::class,
            self::Test => DB\Test::class,
            self::Task => DB\Task::class,
        };
    }

    public function attributes(): string
    {
        return match ($this) {
            self::TaskGroup => 'type active options',
            self::Test => 'title description options',
            self::Task => 'type title description task options',
        };
    }
}
