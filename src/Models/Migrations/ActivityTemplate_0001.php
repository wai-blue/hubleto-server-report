<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class ActivityTemplate_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_activity_templates');
    $this->createTable('servers_activity_templates', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'id_activity_type' => 'int(8) NULL default NULL',
      'description' => 'text',
      'period' => 'int(255)',
      'period_every' => 'int(255)',
      'period_count' => 'int(255)',
      'duration_minutes' => 'int(255)',
      'default_time' => 'time',
      'is_active' => 'int(1)',
    ], ['id', 'id_activity_type', 'period', 'period_every', 'period_count', 'duration_minutes', 'default_time', 'is_active']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_activity_templates');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_activity_templates', 'id_activity_type', 'activity_types', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_activity_templates', 'id_activity_type');
  }
}
