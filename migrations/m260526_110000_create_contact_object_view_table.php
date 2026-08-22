<?php

use yii\db\Migration;

class m260526_110000_create_contact_object_view_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('contact_object_views', [
            'id' => $this->primaryKey(),
            'contact_id' => $this->integer()->notNull()->comment('Contact ID'),
            'object_id' => $this->integer()->notNull()->comment('Object ID'),
            'viewed_at' => $this->dateTime()->notNull()->comment('Last view time'),
            'views_count' => $this->integer()->notNull()->defaultValue(1)->comment('Views count by contact'),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);

        $this->createIndex(
            'uq-contact_object_views-contact_object',
            'contact_object_views',
            ['contact_id', 'object_id'],
            true
        );
        $this->createIndex(
            'idx-contact_object_views-contact_viewed',
            'contact_object_views',
            ['contact_id', 'viewed_at']
        );
        $this->createIndex(
            'idx-contact_object_views-object_id',
            'contact_object_views',
            'object_id'
        );
        $this->addForeignKey(
            'fk-contact_object_views-contact_id',
            'contact_object_views',
            'contact_id',
            'contacts',
            'id',
            'CASCADE',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-contact_object_views-object_id',
            'contact_object_views',
            'object_id',
            'objects',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-contact_object_views-object_id', 'contact_object_views');
        $this->dropForeignKey('fk-contact_object_views-contact_id', 'contact_object_views');
        $this->dropTable('contact_object_views');
    }
}
