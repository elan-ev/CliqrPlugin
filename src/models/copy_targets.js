import Backbone from 'backbone';

const CopyTargetsCollection = Backbone.Collection.extend({
    url() {
        return window.cliqr.config.PLUGIN_URL + 'task_groups/copy_targets?cid=' + window.cliqr.config.CID;
    },
});

export default CopyTargetsCollection;
