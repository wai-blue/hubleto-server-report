<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class ActivityReport_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_activity_reports');
    $this->createTable('servers_activity_reports', [
      'id' => 'int(8) primary key auto_increment',
      'id_activity' => 'int(8) NULL default NULL',
      'activity_subject' => 'varchar(255)',
      'activity_description' => 'text',
      'activity_date' => 'date',
      'activity_time' => 'time',
      'id_server' => 'int(8) NULL default NULL',
      'server_name' => 'varchar(255)',
      'id_worker' => 'int(8) NULL default NULL',
      'worker_name' => 'varchar(255)',
      'steps_performed' => 'text',
      'result' => 'text',
      'followup' => 'text',
    ], ['id', 'id_activity', 'activity_date', 'activity_time', 'id_server', 'id_worker']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_activity_reports');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_activity_reports', 'id_activity', 'servers_activities', onDelete: 'SET NULL');
    $this->addForeignKey('servers_activity_reports', 'id_server', 'servers', onDelete: 'SET NULL');
    $this->addForeignKey('servers_activity_reports', 'id_worker', 'users', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_activity_reports', 'id_activity');
    $this->dropForeignKey('servers_activity_reports', 'id_server');
    $this->dropForeignKey('servers_activity_reports', 'id_worker');
  }
}
