<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class StackItem_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_stack_items');
    $this->createTable('servers_stack_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_server' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'version' => 'varchar(255)',
      'configuration' => 'text',
      'datetime_recorded' => 'datetime',
      'id_recorded_by' => 'int(8) NULL default NULL',
      'is_current' => 'int(1)',
      'note' => 'text',
    ], ['id', 'id_server', 'datetime_recorded', 'id_recorded_by', 'is_current']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_stack_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_stack_items', 'id_server', 'servers', onDelete: 'CASCADE');
    $this->addForeignKey('servers_stack_items', 'id_recorded_by', 'users', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_stack_items', 'id_server');
    $this->dropForeignKey('servers_stack_items', 'id_recorded_by');
  }
}
