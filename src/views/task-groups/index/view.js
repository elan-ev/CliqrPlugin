import { CollectionView } from 'backbone.marionette';
import { showConfirmDialog, showDialog } from '../../../dialog.js';
import showError from '../../../error.js';
import * as TaskGroups from '../index.js';
// import EmptyView from './empty'
import ListItemView from './list-item.js';
import indexTemplate from './view.hbs';
import Radio from 'backbone.radio';
import CopyTargetsCollection from '../../../models/copy_targets.js';

export default CollectionView.extend({
    className: 'cliqr--task-groups-index',

    childView: ListItemView,
    childViewContainer: '.task-groups tbody',
    childViewOptions() {
        return { store: this.store };
    },
    childViewEventPrefix: 'childview',

    // emptyView: EmptyView,

    template: indexTemplate,

    ui: {
        add: '.js-add-task-group',
        import: '.js-import-task-group',
    },

    triggers: {
        'click @ui.add': 'add:taskgroup',
        'click @ui.import': 'import:taskgroup',
    },

    initialize({ store }) {
        this.store = store;
        store.trigger('navigation', 'task-groups');
        Radio.channel('layout').request('change:pagetitle', 'Fragensammlungen');
    },

    onAddTaskgroup(view, event) {
        event.preventDefault();
        const createDialog = new TaskGroups.CreateView({
            collection: this.collection,
            store: this.store,
        });
        showDialog(createDialog.render(), { title: 'Fragensammlung erstellen', size: 'small' })
            .then((closer) => createDialog.once('cancel', closer))
            .catch((error) => {
                showError('Could not create task group', error);
            });
    },

    onImportTaskgroup(view, event) {
        event.preventDefault();

        const importDialog = new TaskGroups.ImportView({
            collection: this.collection,
            store: this.store,
        });
        showDialog(importDialog.render(), { title: 'Fragensammlung importieren' })
            .then((closer) => importDialog.once('cancel', closer))
            .catch((error) => {
                showError('Could not import task group', error);
            });
    },

    onChildviewRemoveTaskgroup({ model }, event) {
        event.preventDefault();

        showConfirmDialog(
            `Wollen Sie die Fragensammlung "${model.get('title')}" wirklich löschen?`,
            () => {
                model.destroy().catch((error) => {
                    showError('Could not remove task group', error);
                });
            },
        );
    },

    onChildviewDuplicateTaskgroup({ model }, event) {
        event.preventDefault();

        model
            .duplicate()
            .then((taskGroup) => {
                this.collection.add(taskGroup);
                return null;
            })
            .catch((error) => {
                showError('Could not duplicate task group', error);
            });
    },

    onChildviewExportTaskgroup({ model }, event) {
        event.preventDefault();

        window.open(model.exportURL());
    },

    onChildviewCopyTaskgroup({ model }, event) {
        event.preventDefault();

        Radio.channel('layout').request('show:loading');
        const targets = new CopyTargetsCollection();
        targets
            .fetch()
            .then(() => this.openCopyDialog([model], targets))
            .catch((error) => showError('Could not load copy targets', error))
            .then(() => Radio.channel('layout').request('hide:loading'));
    },

    openCopyDialog(taskGroups, targets) {
        const copyDialog = new TaskGroups.CopyView({ taskGroups, targets, store: this.store });
        return showDialog(copyDialog.render(), { title: 'Fragensammlung kopieren', size: 'medium' }).then(
            (closer) => copyDialog.once('cancel', closer),
        );
    },
});