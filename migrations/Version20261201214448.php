<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201214448 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial : venue, seat, event, performance, tariff, orders, ticket, seat_hold avec contraintes d unicité (place par salle, billet par représentation, hold par représentation)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE event (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, description LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE orders (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, status VARCHAR(255) NOT NULL, total_cents INT NOT NULL, channel VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_E52FFDEEAEA34913 (reference), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE performance (id INT AUTO_INCREMENT NOT NULL, starts_at DATETIME NOT NULL, status VARCHAR(255) NOT NULL, event_id INT NOT NULL, INDEX IDX_82D7968171F7E88B (event_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE seat (id INT AUTO_INCREMENT NOT NULL, row_label VARCHAR(10) NOT NULL, number INT NOT NULL, category VARCHAR(255) NOT NULL, active TINYINT NOT NULL, venue_id INT NOT NULL, UNIQUE INDEX uniq_seat_venue_row_number (venue_id, row_label, number), INDEX IDX_3D5C366640A73EBA (venue_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE seat_hold (id INT AUTO_INCREMENT NOT NULL, expires_at DATETIME NOT NULL, performance_id INT NOT NULL, seat_id INT NOT NULL, UNIQUE INDEX uniq_seat_hold_performance_seat (performance_id, seat_id), INDEX IDX_8E93C7E6B91ADEEE (performance_id), INDEX IDX_8E93C7E6C1DAFE35 (seat_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tariff (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, price_cents INT NOT NULL, active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ticket (id INT AUTO_INCREMENT NOT NULL, unit_price_cents INT NOT NULL, status VARCHAR(255) NOT NULL, order_id INT NOT NULL, performance_id INT NOT NULL, seat_id INT NOT NULL, tariff_id INT NOT NULL, UNIQUE INDEX uniq_ticket_performance_seat (performance_id, seat_id), INDEX IDX_97A0ADA38D9F6D38 (order_id), INDEX IDX_97A0ADA3B91ADEEE (performance_id), INDEX IDX_97A0ADA3C1DAFE35 (seat_id), INDEX IDX_97A0ADA392348FD2 (tariff_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE venue (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, address VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE performance ADD CONSTRAINT FK_82D7968171F7E88B FOREIGN KEY (event_id) REFERENCES event (id)');
        $this->addSql('ALTER TABLE seat ADD CONSTRAINT FK_3D5C366640A73EBA FOREIGN KEY (venue_id) REFERENCES venue (id)');
        $this->addSql('ALTER TABLE seat_hold ADD CONSTRAINT FK_8E93C7E6B91ADEEE FOREIGN KEY (performance_id) REFERENCES performance (id)');
        $this->addSql('ALTER TABLE seat_hold ADD CONSTRAINT FK_8E93C7E6C1DAFE35 FOREIGN KEY (seat_id) REFERENCES seat (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA38D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3B91ADEEE FOREIGN KEY (performance_id) REFERENCES performance (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3C1DAFE35 FOREIGN KEY (seat_id) REFERENCES seat (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA392348FD2 FOREIGN KEY (tariff_id) REFERENCES tariff (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE performance DROP FOREIGN KEY FK_82D7968171F7E88B');
        $this->addSql('ALTER TABLE seat DROP FOREIGN KEY FK_3D5C366640A73EBA');
        $this->addSql('ALTER TABLE seat_hold DROP FOREIGN KEY FK_8E93C7E6B91ADEEE');
        $this->addSql('ALTER TABLE seat_hold DROP FOREIGN KEY FK_8E93C7E6C1DAFE35');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA38D9F6D38');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA3B91ADEEE');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA3C1DAFE35');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA392348FD2');
        $this->addSql('DROP TABLE event');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE performance');
        $this->addSql('DROP TABLE seat');
        $this->addSql('DROP TABLE seat_hold');
        $this->addSql('DROP TABLE tariff');
        $this->addSql('DROP TABLE ticket');
        $this->addSql('DROP TABLE venue');
    }
}
