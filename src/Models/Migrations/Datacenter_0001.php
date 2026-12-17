<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class Datacenter_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_datacenters');
    $this->createTable('servers_datacenters', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'street_line_1' => 'varchar(255)',
      'street_line_2' => 'varchar(255)',
      'city' => 'varchar(255)',
      'postal_code' => 'varchar(255)',
      'id_country' => 'int(8) NULL default NULL',
      'access_info' => 'text',
      'description' => 'text',
      'note' => 'text',
    ], ['id', 'id_country']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_datacenters');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_datacenters', 'id_country', 'countries', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_datacenters', 'id_country');
  }
}
