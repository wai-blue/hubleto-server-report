<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class HealthStatus_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_health_statuses');
    $this->createTable('servers_health_statuses', [
      'id' => 'int(8) primary key auto_increment',
      'id_server' => 'int(8) NULL default NULL',
      'datetime_checked' => 'datetime',
      'overall' => 'int(255)',
      'status' => 'text',
      'note' => 'text',
      'id_checked_by' => 'int(8) NULL default NULL',
    ], ['id', 'id_server', 'datetime_checked', 'overall', 'id_checked_by']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_health_statuses');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_health_statuses', 'id_server', 'servers', onDelete: 'CASCADE');
    $this->addForeignKey('servers_health_statuses', 'id_checked_by', 'users', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_health_statuses', 'id_server');
    $this->dropForeignKey('servers_health_statuses', 'id_checked_by');
  }
}
