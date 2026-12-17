<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class Server_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers');
    $this->createTable('servers', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'description' => 'text',
      'connection_details' => 'text',
      'doc_url_1' => 'varchar(255)',
      'doc_url_2' => 'varchar(255)',
      'doc_url_3' => 'varchar(255)',
      'is_closed' => 'int(1)',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'id_customer' => 'int(8) NULL default NULL',
      'id_datacenter' => 'int(8) NULL default NULL',
      'room' => 'varchar(255)',
      'rack' => 'varchar(255)',
      'rack_position' => 'varchar(255)',
      'id_provider' => 'int(8) NULL default NULL',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'note' => 'text',
      'id_template' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
      'pdf' => 'varchar(255)',
    ], ['id', 'is_closed', 'id_owner', 'id_manager', 'id_customer', 'id_datacenter', 'id_provider', 'id_workflow', 'id_workflow_step', 'id_template', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers', 'id_owner', 'users', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_manager', 'users', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_customer', 'customers', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_datacenter', 'servers_datacenters', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_provider', 'servers_providers', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_workflow', 'workflows', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_workflow_step', 'workflow_steps', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_template', 'documents_templates', onDelete: 'SET NULL');
    $this->addForeignKey('servers', 'id_document', 'documents', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers', 'id_owner');
    $this->dropForeignKey('servers', 'id_manager');
    $this->dropForeignKey('servers', 'id_customer');
    $this->dropForeignKey('servers', 'id_datacenter');
    $this->dropForeignKey('servers', 'id_provider');
    $this->dropForeignKey('servers', 'id_workflow');
    $this->dropForeignKey('servers', 'id_workflow_step');
    $this->dropForeignKey('servers', 'id_template');
    $this->dropForeignKey('servers', 'id_document');
  }
}
