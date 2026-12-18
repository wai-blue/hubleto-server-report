<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Thresholds of metrics of servers (see Models\Threshold).
 */
class Threshold_0001 extends Migration
{

  /**
   * Creates the table.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->dropTable('servers_thresholds');
    $this->createTable('servers_thresholds', [
      'id' => 'int(8) primary key auto_increment',
      'id_server' => 'int(8) NULL default NULL',
      'metric' => 'varchar(255)',
      'min_value' => 'decimal(14, 4) NULL default NULL',
      'max_value' => 'decimal(14, 4) NULL default NULL',
      'overall_below_min' => 'int(1)',
      'overall_above_max' => 'int(1)',
    ], ['id', 'id_server']);
  }

  /**
   * Drops the table.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropTable('servers_thresholds');
  }

  /**
   * Adds the foreign key to `servers`.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_thresholds', 'id_server', 'servers', onDelete: 'CASCADE');
  }

  /**
   * Drops the foreign key to `servers`.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_thresholds', 'id_server');
  }
}
