<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class Provider_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_providers');
    $this->createTable('servers_providers', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'contact_person' => 'varchar(255)',
      'email' => 'varchar(255)',
      'phone' => 'varchar(255)',
      'website' => 'varchar(255)',
      'street_line_1' => 'varchar(255)',
      'street_line_2' => 'varchar(255)',
      'city' => 'varchar(255)',
      'postal_code' => 'varchar(255)',
      'id_country' => 'int(8) NULL default NULL',
      'invoicing_name' => 'varchar(255)',
      'invoicing_address' => 'text',
      'tax_id' => 'varchar(255)',
      'vat_id' => 'varchar(255)',
      'invoicing_email' => 'varchar(255)',
      'note' => 'text',
    ], ['id', 'id_country']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_providers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_providers', 'id_country', 'countries', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_providers', 'id_country');
  }
}
