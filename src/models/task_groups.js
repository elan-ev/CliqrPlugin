import Backbone from 'backbone';
import TaskGroup from './task_group.js';

const TaskGroupsCollection = Backbone.Collection.extend({
    model: TaskGroup,

    url() {
        return window.cliqr.config.PLUGIN_URL + 'task_groups?cid=' + window.cliqr.config.CID;
    },

    comparator(model) {
        return parseInt(model.id, 10);
    },

    copy(ids, targetCourseId) {
        return Backbone.ajax({
            accepts: 'application/json',
            contentType: 'application/json',
            data: JSON.stringify({ task_group_ids: ids, target_course: targetCourseId }),
            method: 'POST',
            url: window.cliqr.config.PLUGIN_URL + 'task_groups/copy?cid=' + window.cliqr.config.CID,
        });
    },
});

export default TaskGroupsCollection;