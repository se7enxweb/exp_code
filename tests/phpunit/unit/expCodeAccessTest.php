<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_code
 */

use PHPUnit\Framework\TestCase;

class expCodeAccessTest extends TestCase
{
    private function ws()
    {
        return new expCodeWorkspace( sys_get_temp_dir(), array() );
    }

    public function testScopesOfPolicyResults()
    {
        $this->assertSame( array( 'all' ), expCodeAccess::scopesOf( array( 'accessWord' => 'yes' ) ) );
        $this->assertSame( array(), expCodeAccess::scopesOf( array( 'accessWord' => 'no' ) ) );
        $this->assertSame( array( 'design' ), expCodeAccess::scopesOf( array( 'accessWord' => 'limited', 'policies' => array( array( 'Scope' => array( 'design' ) ) ) ) ) );
        // a second policy without the limitation widens to everything
        $this->assertSame( array( 'all' ), expCodeAccess::scopesOf( array( 'accessWord' => 'limited', 'policies' => array( array( 'Scope' => array( 'design' ) ), array() ) ) ) );
    }

    public function testDesignerSeesDesignFilesOnly()
    {
        $a = new expCodeAccess( $this->ws(), array( 'read' => array( 'design' ), 'edit' => array( 'design' ) ) );
        $this->assertTrue( $a->allows( 'read', 'design/admin4/templates/a.tpl' ) );
        $this->assertFalse( $a->allows( 'read', 'settings/site.ini' ) );
        $this->assertFalse( $a->allows( 'publish', 'design/admin4/templates/a.tpl' ) );
        $this->assertFalse( $a->has( 'secrets' ) );
        $this->expectException( expCodeException::class );
        $a->check( 'read', 'config.php' );
    }

    public function testAdministratorSeesEverything()
    {
        $a = new expCodeAccess( $this->ws(), array_fill_keys( expCodeAccess::FUNCTIONS, array( 'all' ) ) );
        $this->assertTrue( $a->allows( 'publish', 'kernel/classes/x.php' ) );
        $this->assertTrue( $a->has( 'shell' ) );
    }
}
