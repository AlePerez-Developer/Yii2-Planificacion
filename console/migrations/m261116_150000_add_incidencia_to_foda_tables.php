<?php

use yii\db\Migration;

/**
 * Agrega Incidencia VARCHAR(10) NOT NULL a FODAInstitucion y FODAUnidad.
 */
class m261116_150000_add_incidencia_to_foda_tables extends Migration
{
    public function safeUp()
    {
        $this->agregarIncidenciaSiFalta('FODAInstitucion');
        $this->agregarIncidenciaSiFalta('FODAUnidad');
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('FODAInstitucion', true)?->getColumn('Incidencia')) {
            $this->dropColumn('FODAInstitucion', 'Incidencia');
        }
        if ($this->db->getTableSchema('FODAUnidad', true)?->getColumn('Incidencia')) {
            $this->dropColumn('FODAUnidad', 'Incidencia');
        }
    }

    private function agregarIncidenciaSiFalta(string $tabla): void
    {
        $schema = $this->db->getTableSchema($tabla, true);
        if ($schema === null || $schema->getColumn('Incidencia') !== null) {
            return;
        }

        $this->addColumn($tabla, 'Incidencia', $this->string(10)->notNull()->defaultValue('Media'));
    }
}
