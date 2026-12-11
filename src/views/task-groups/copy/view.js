import Radio from 'backbone.radio';
import { View } from 'backbone.marionette';
import showError from '../../../error.js';
import template from './copy.hbs';

export default View.extend({
    tagName: 'article',

    className: 'cliqr--task-groups-copy',

    events: {
        'submit form': 'onClickCopy',
        'click .js-cancel': 'onClickCancel',
    },

    initialize({ taskGroups, targets, store }) {
        this.taskGroups = taskGroups;
        this.targets = targets;
        this.store = store;
        store.trigger('navigation', 'task-groups');
    },

    template,

    templateContext() {
        return {
            multiple: this.taskGroups.length > 1,
            taskGroups: this.taskGroups.map((taskGroup) => ({
                id: taskGroup.id,
                title: taskGroup.get('title'),
            })),
            targets: this.targets.toJSON(),
            hasTargets: this.targets.length > 0,
        };
    },

    onClickCopy(event) {
        event.preventDefault();

        const targetCourseId = this.$('form')[0].target_course.value;
        if (!targetCourseId) {
            return;
        }

        const ids = this.taskGroups.map((taskGroup) => taskGroup.id);

        Radio.channel('layout').request('show:loading');
        this.store.taskGroups
            .copy(ids, targetCourseId)
            .then(() => {
                alert("Erfolgreich kopiert");
                this.trigger('cancel', event, this);
            })
            .catch((error) => showError('Fragensammlungen konnten nicht kopiert werden', error))
            .then(() => Radio.channel('layout').request('hide:loading'));
    },

    onClickCancel(event) {
        event.preventDefault();
        this.trigger('cancel', event, this);
    },
});