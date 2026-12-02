<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202184439 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lien optionnel seat_hold -> orders (order_id nullable) pour identifier le hold d une meme commande lors de l achat';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE seat_hold ADD order_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE seat_hold ADD CONSTRAINT FK_8E93C7E68D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_8E93C7E68D9F6D38 ON seat_hold (order_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE seat_hold DROP FOREIGN KEY FK_8E93C7E68D9F6D38');
        $this->addSql('DROP INDEX IDX_8E93C7E68D9F6D38 ON seat_hold');
        $this->addSql('ALTER TABLE seat_hold DROP order_id');
    }
}
