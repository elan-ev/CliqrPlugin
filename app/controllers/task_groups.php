<?php

namespace Cliqr;

use Cliqr\DB\Assignment;

require_once 'cliqr_studip_controller.php';

/**
 * @property string $cid
 */
class TaskGroupsController extends CliqrStudipController
{
    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        $this->cid = $this->requireContext();
    }

    /***************************************************************************/
    /* ACTIONS                                                                 */
    /***************************************************************************/

    public function index_action()
    {
        if (!$this->can('index', 'TaskGroup')) {
            throw new \Trails_Exception(403);
        }

        $taskGroups = Assignment::findTaskGroups($this->cid);
        $this->render_json(
            $taskGroups->map(
                function ($tg) {
                    return $tg->getTaskGroupJSON();
                }
            )
        );
    }

    public function show_action($id)
    {
        $taskGroup = Assignment::findTaskGroup($this->cid, $id);

        if (!$this->can('read', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$taskGroup) {
            throw new \Cliqr\RecordNotFound();
        }

        $includes = explode(',', \Request::get('include', ''));
        $json = $taskGroup->getTaskGroupJSON(in_array('tasks', $includes));

        $this->render_json($json);
    }

    public function create_action()
    {
        if (!$this->can('create', 'TaskGroup')) {
            throw new \Trails_Exception(403);
        }

        if (!$this->hasJSONContentType()) {
            throw new \Trails_Exception(400, 'TODO: has to be JSON');
        }
        $json = $this->parseJSONBody();

        if (!array_key_exists('title', $json)) {
            throw new \Trails_Exception(400, 'TODO: title required');
        }

        $taskGroup = Assignment::createTaskGroup('course', $this->cid, $json);
        $this->render_json($taskGroup->toJSON());
    }

    public function update_action($id)
    {
        $taskGroup = Assignment::findTaskGroup($this->cid, $id);

        if (!$this->can('update', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$taskGroup) {
            throw new \Cliqr\RecordNotFound();
        }

        if (!$this->hasJSONContentType()) {
            throw new \Trails_Exception(400, 'TODO: has to be JSON');
        }
        $json = $this->parseJSONBody();

        if (!array_key_exists('title', $json)) {
            throw new \Trails_Exception(400, 'TODO: title required');
        }

        $test = $taskGroup->test;
        $test->title = $json['title'];
        $test->store();

        $this->render_json($taskGroup->toJSON());
    }

    public function destroy_action($id)
    {
        $taskGroup = Assignment::findTaskGroup($this->cid, $id);

        if (!$this->can('delete', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$taskGroup) {
            throw new \Cliqr\RecordNotFound();
        }

        $test = $taskGroup->test;
        $tasks = $test->tasks;

        foreach ($tasks as $task) {
            foreach ($task->getVotings() as $voting) {
                $voting->test->delete();
            }
            $task->delete();
        }

        $test->delete();

        $this->render_json(['status' => 'OK']);
    }

    public function export_action($id)
    {
        $taskGroup = Assignment::findTaskGroup($this->cid, $id);

        if (!$this->can('export', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$taskGroup) {
            throw new \Cliqr\RecordNotFound();
        }

        $exporter = new \Cliqr\Exporter();

        $exportString = $exporter->exportTaskGroup($taskGroup);

        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            $this->response->add_header('Pragma', 'public');
            $this->response->add_header('Cache-Control', 'private');
        } else {
            $this->response->add_header('Pragma', 'no-cache');
            $this->response->add_header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }
        $filename = preg_replace(
            '/[^a-zA-Z0-9-_.]+/',
            '-',
            sprintf(
                'cliqr-tasks-%s.%s.json',
                $taskGroup->test->title,
                $taskGroup->range_id
            )
        );

        $this->response->add_header('Content-Disposition', 'attachment;filename="' . $filename . '"');
        $this->response->add_header('Content-Description', 'File Transfer');
        $this->response->add_header('Content-Transfer-Encoding', 'binary');
        $this->response->add_header('Content-Type', 'application/json;charset=utf-8');
        $this->response->add_header('Content-Length', strlen($exportString));

        $this->render_text($exportString);
    }

    public function import_action()
    {
        if (!$this->can('import', 'TaskGroup')) {
            throw new \Trails_Exception(403);
        }

        if (empty($_FILES) || !isset($_FILES['task-group-import-file'])) {
            throw new \Trails_Exception(400);
        }

        if (!is_uploaded_file($tmpname = $_FILES['task-group-import-file']['tmp_name'])) {
            throw new \Trails_Exception(400, 'Datei wurde fehlerhaft hochgeladen:');
        }

        if ($error = $_FILES['task-group-import-file']['error']) {
            throw new \Trails_Exception(400, 'Datei wurde fehlerhaft hochgeladen:');
        }

        $importer = new \Cliqr\Importer('course', $this->cid);
        $importer->importString(file_get_contents($tmpname));

        $this->redirect('');
    }

    public function copy_dialog_action()
    {
        \CSRFProtection::verifyUnsafeRequest();
        $this->taskGroups = $this->selectedTaskGroups();
        $this->courses = $this->copyTargetCourses();
        \PageLayout::setTitle(_('Fragensammlungen kopieren'));
    }

    public function copy_action()
    {
        \CSRFProtection::verifyUnsafeRequest();
        $taskGroups = $this->selectedTaskGroups();
        $targetId = self::ensureMD5(\Request::option('target_course'));
        $courses = $this->copyTargetCourses();
        $target = null;
        foreach ($courses as $course) {
            if ($course->id === $targetId) {
                $target = $course;
                break;
            }
        }
        if (!$target || !$GLOBALS['perm']->have_studip_perm('tutor', $targetId)) {
            throw new \Trails_Exception(403);
        }

        $exporter = new \Cliqr\Exporter();
        $importer = new \Cliqr\Importer('course', $targetId);
        $importer->importString($exporter->exportTaskGroups($taskGroups));

        \PageLayout::postSuccess(sprintf(
            ngettext('Die Fragensammlung wurde nach „%s“ kopiert.', 'Die Fragensammlungen wurden nach „%s“ kopiert.', count($taskGroups)),
            htmlReady($target->name)
        ));
        if (!$this->plugin->isActivated($targetId)) {
            \PageLayout::postInfo(_('Cliqr muss in der Zielveranstaltung aktiviert werden, damit die kopierten Fragensammlungen dort sichtbar sind.'));
        }
        $this->redirect('', ['cid' => $this->cid]);
    }

    private function selectedTaskGroups()
    {
        if (!$this->can('index', 'TaskGroup')) {
            throw new \Trails_Exception(403);
        }

        $ids = \Request::getArray('task_group_ids');
        if (!$ids) {
            throw new \Trails_Exception(400, 'Bitte wählen Sie mindestens eine Fragensammlung aus.');
        }

        $groups = [];
        foreach ($ids as $id) {
            if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/', $id)) {
                throw new \Trails_Exception(400, 'Ungültige Fragensammlung.');
            }
            if (isset($groups[$id])) {
                continue;
            }
            $group = Assignment::findTaskGroup($this->cid, $id);
            if (!$group || $group->range_type !== 'course' || !$this->can('read', 'TaskGroup', $group)) {
                throw new \Trails_Exception(403);
            }
            $groups[$id] = $group;
        }

        return array_values($groups);
    }

    private function copyTargetCourses()
    {
        $semester = \Semester::findCurrent();
        if (!$semester) {
            throw new \RuntimeException('Das aktuelle Semester konnte nicht ermittelt werden.');
        }

        return \Course::findBySQL(
            "JOIN seminar_user ON seminar_user.Seminar_id = seminare.Seminar_id
             LEFT JOIN semester_courses ON semester_courses.course_id = seminare.Seminar_id
             WHERE seminar_user.user_id = ? AND seminar_user.status IN ('dozent', 'tutor')
               AND (semester_courses.semester_id = ? OR semester_courses.semester_id IS NULL)
             ORDER BY seminare.Name",
            [$GLOBALS['user']->id, $semester->id]
        );
    }

    public function duplicate_action($id)
    {
        $taskGroup = Assignment::findTaskGroup($this->cid, $id);

        if (!$this->can('create', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$taskGroup) {
            throw new \Cliqr\RecordNotFound();
        }

        $duplicate = $taskGroup->duplicateTaskGroup();

        $this->redirect('task_groups/show/' . $duplicate->id);
    }

    /**
     * @SuppressWarnings(PHPMD.CamelCaseMethodName)
     */
    public function tasks_action($taskGroupId)
    {
        if (!$taskGroup = Assignment::findTaskGroup($this->cid, $taskGroupId)) {
            throw new \Cliqr\RecordNotFound();
        }

        switch (\Request::method()) {
            case 'GET':
                return $this->fetchTasksRelationship($taskGroup);
            case 'PATCH':
                return $this->updateTasksRelationship($taskGroup);
        }

        throw new \Trails_Exception(405);
    }

    private function fetchTasksRelationship(Assignment $taskGroup)
    {
        if (!$this->can('read', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        $this->render_json(array_map('intval', $taskGroup->test->testtasks->pluck('task_id')));
    }

    private function updateTasksRelationship(Assignment $taskGroup)
    {
        if (!$this->can('update', 'TaskGroup', $taskGroup)) {
            throw new \Trails_Exception(403);
        }

        if (!$this->hasJSONContentType()) {
            throw new \Trails_Exception(400, 'Content-Type must be application/json.');
        }

        if (!is_array($positions = $this->parseJSONBody())) {
            throw new \Trails_Exception(400, 'Content must be JSON encoded array of integers.');
        }

        $newPositions = array_map('intval', $positions);
        $oldPositions = array_map('intval', $taskGroup->test->testtasks->pluck('task_id'));

        if (
            count($newPositions) !== count($oldPositions)
            || count(array_diff($newPositions, $oldPositions))
        ) {
            throw new \Trails_Exception(400);
        }

        $query = 'UPDATE etask_test_tasks SET position = FIND_IN_SET(task_id, ?) WHERE test_id = ?';
        $args = [join(',', $newPositions), $taskGroup->test->id];

        $dbm = \DBManager::get();
        $stmt = $dbm->prepare($query);
        $stmt->execute($args);

        $this->set_status(204);
        $this->render_nothing();
    }
}