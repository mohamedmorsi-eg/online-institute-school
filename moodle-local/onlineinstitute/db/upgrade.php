<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for the Online Institute local plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_onlineinstitute_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026122902) {
        $table = new xmldb_table('local_oi_guardian');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('guardianid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learnerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('relationship', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'guardian');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('guardian_fk', XMLDB_KEY_FOREIGN, ['guardianid'], 'user', ['id']);
        $table->add_key('learner_fk', XMLDB_KEY_FOREIGN, ['learnerid'], 'user', ['id']);
        $table->add_key('createdby_fk', XMLDB_KEY_FOREIGN, ['createdby'], 'user', ['id']);
        $table->add_index('guardian_learner_uix', XMLDB_INDEX_UNIQUE, ['guardianid', 'learnerid']);
        $table->add_index('learner_ix', XMLDB_INDEX_NOTUNIQUE, ['learnerid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026122902, 'local', 'onlineinstitute');
    }

    if ($oldversion < 2026122903) {
        $table = new xmldb_table('local_oi_guardian');

        $field = new xmldb_field('verificationstatus', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL, null, 'pending', 'relationship');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('verifiedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'verificationstatus');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('timeverified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'verifiedby');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('status_ix', XMLDB_INDEX_NOTUNIQUE, ['verificationstatus']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026122903, 'local', 'onlineinstitute');
    }

    if ($oldversion < 2026122925) {
        // Release 0.5.31 contains application and language changes only; no schema changes.
        upgrade_plugin_savepoint(true, 2026122925, 'local', 'onlineinstitute');
    }

    if ($oldversion < 2026122926) {
        // Release 0.5.32 adds the role-aware live classroom portal; no schema changes.
        upgrade_plugin_savepoint(true, 2026122926, 'local', 'onlineinstitute');
    }

    if ($oldversion < 2026122927) {
        // Release 0.5.33 adds a capability-checked shortcut to Moodle's native BBB activity form.
        upgrade_plugin_savepoint(true, 2026122927, 'local', 'onlineinstitute');
    }

    return true;
}
