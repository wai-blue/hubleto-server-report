<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class ServerActivity_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_activities');
    $this->createTable('servers_activities', [
      'id' => 'int(8) primary key auto_increment',
      'subject' => 'varchar(255)',
      'location' => 'varchar(255)',
      'online_meeting_link' => 'varchar(255)',
      'description' => 'text',
      'id_activity_type' => 'int(8) NULL default NULL',
      'date_start' => 'date',
      'time_start' => 'time',
      'date_end' => 'date',
      'time_end' => 'time',
      'recurrence' => 'text',
      'all_day' => 'int(1)',
      'completed' => 'int(1)',
      'meeting_minutes_link' => 'varchar(255)',
      'meeting_minutes' => 'text',
      'id_owner' => 'int(8) NULL default NULL',
      'id_server' => 'int(8) NULL default NULL',
      'id_template' => 'int(8) NULL default NULL',
    ], ['id', 'id_activity_type', 'date_start', 'time_start', 'date_end', 'time_end', 'all_day', 'completed', 'id_owner', 'id_server', 'id_template']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_activities');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_activities', 'id_activity_type', 'activity_types', onDelete: 'SET NULL');
    $this->addForeignKey('servers_activities', 'id_owner', 'users');
    $this->addForeignKey('servers_activities', 'id_server', 'servers', onDelete: 'CASCADE');
    $this->addForeignKey('servers_activities', 'id_template', 'servers_activity_templates', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_activities', 'id_activity_type');
    $this->dropForeignKey('servers_activities', 'id_owner');
    $this->dropForeignKey('servers_activities', 'id_server');
    $this->dropForeignKey('servers_activities', 'id_template');
  }
}
