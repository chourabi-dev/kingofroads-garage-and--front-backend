<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201231324 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE work_log (id INT AUTO_INCREMENT NOT NULL, description LONGTEXT NOT NULL, parts LONGTEXT DEFAULT NULL, performed_at DATETIME NOT NULL, created_at DATETIME NOT NULL, bike_id INT NOT NULL, maintenance_id INT DEFAULT NULL, INDEX IDX_F5513F59D5A4816F (bike_id), INDEX IDX_F5513F59F6C202BC (maintenance_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE work_log ADD CONSTRAINT FK_F5513F59D5A4816F FOREIGN KEY (bike_id) REFERENCES bike (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE work_log ADD CONSTRAINT FK_F5513F59F6C202BC FOREIGN KEY (maintenance_id) REFERENCES maintenance (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE work_log DROP FOREIGN KEY FK_F5513F59D5A4816F');
        $this->addSql('ALTER TABLE work_log DROP FOREIGN KEY FK_F5513F59F6C202BC');
        $this->addSql('DROP TABLE work_log');
    }
}
