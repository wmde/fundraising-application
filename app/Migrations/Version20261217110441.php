<?php

declare( strict_types = 1 );

namespace WMDE\Fundraising\Frontend\App\Migrations;

use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Name\Identifier;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217110441 extends AbstractMigration {

	/* these should match the defaults in \Symfony\Component\Cache\Adapter\DoctrineDbalAdapter */
	private const string TABLE = 'cache_items';
	private const string ID_COL = 'item_id';
	private const string DATA_COL = 'item_data';
	private const string LIFETIME_COL = 'item_lifetime';
	private const string TIME_COL = 'item_time';

    public function getDescription(): string {
        return 'Create cache_items table (used for the rate_limiter.cache)';
    }

    public function up(Schema $schema): void {
		// based on \Symfony\Component\Cache\Adapter\DoctrineDbalAdapter::buildSchemaTable()
		$schema->edit()->addTable( Table::editor()
			->setUnquotedName( self::TABLE )
			->addColumn( Column::editor()
				->setUnquotedName( self::ID_COL )
				->setTypeName( 'binary' )
				->setLength( 255 )
				->create() )
			->addColumn( Column::editor()
				->setUnquotedName( self::DATA_COL )
				->setTypeName( 'blob' )
				->setLength( 16777215 )
				->create() )
			->addColumn( Column::editor()
				->setUnquotedName( self::LIFETIME_COL )
				->setTypeName( 'integer' )
				->setUnsigned( true )
				->setNotNull( false )
				->create() )
			->addColumn( Column::editor()
				->setUnquotedName( self::TIME_COL )
				->setTypeName( 'integer' )
				->setUnsigned( true )
				->create() )
			->addPrimaryKeyConstraint( new PrimaryKeyConstraint( null, [
				new UnqualifiedName( Identifier::unquoted( self::ID_COL ) ),
			], true ) )
			->create() );
    }

    public function down( Schema $schema ): void {
		$schema->edit()->dropTableByUnquotedName( self::TABLE );
    }
}
