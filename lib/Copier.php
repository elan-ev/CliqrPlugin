<?php

namespace Cliqr;

class Copier
{
    public function copyTaskGroups(array $taskGroups, \Course $target)
    {
        $dbh = \DBManager::get();
        $dbh->beginTransaction();

        try {
            $copies = array_map(
                fn (DB\Assignment $taskGroup) => $this->copyTaskGroup($taskGroup, $target),
                $taskGroups
            );
            $dbh->commit();

            return $copies;
        } catch (\Throwable $exception) {
            $dbh->rollBack();
            throw $exception;
        }
    }

    public function copyTaskGroup(DB\Assignment $taskGroup, \Course $target)
    {
        $copy = DB\Assignment::build($taskGroup->toArray(TaskGroupEntityType::TaskGroup->attributes()));
        $copy->range_type = 'course';
        $copy->range_id = $target->id;
        $copy->test_id = $this->copyTest($taskGroup->test)->id;
        if (!$copy->store()) {
            throw new \RuntimeException('Could not store copied task group');
        }

        return $copy;
    }

    private function copyTest(DB\Test $test)
    {
        $copy = DB\Test::build($test->toArray(TaskGroupEntityType::Test->attributes()));
        $copy->user_id = $GLOBALS['user']->id;
        $copy->mkdate = $copy->chdate = time();
        if (!$copy->store()) {
            throw new \RuntimeException('Could not store copied test');
        }

        foreach ($test->getTasks() as $task) {
            $copy->addTask($this->copyTask($task));
        }

        return $copy;
    }

    private function copyTask(DB\Task $task)
    {
        $copy = DB\Task::build($task->toArray(TaskGroupEntityType::Task->attributes()));
        $copy->user_id = $GLOBALS['user']->id;
        $copy->mkdate = $copy->chdate = time();
        if (!$copy->store()) {
            throw new \RuntimeException('Could not store copied task');
        }

        return $copy;
    }
}
