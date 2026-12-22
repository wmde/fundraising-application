<?php

declare( strict_types = 1 );

namespace WMDE\Fundraising\Frontend\Tests\EdgeToEdge\Routes;

use PHPUnit\Framework\Attributes\CoversClass;
use WMDE\Fundraising\Frontend\App\Controllers\StaticContent\ContactRequestController;
use WMDE\Fundraising\Frontend\Infrastructure\Mail\Messenger;
use WMDE\Fundraising\Frontend\Tests\EdgeToEdge\WebRouteTestCase;

#[CoversClass( ContactRequestController::class )]
class GetInTouchRouteTest extends WebRouteTestCase {

	use GetApplicationVarsTrait;

	public function testGivenValidRequest_contactRequestIsProperlyProcessed(): void {
		$this->modifyConfiguration( [ 'skin' => 'laika' ] );
		$client = $this->createClient();
		$client->followRedirects( false );

		$client->request(
			'POST',
			'/contact/get-in-touch',
			[
				'firstname' => 'Curious',
				'lastname' => 'Guy',
				'email' => 'curious.guy@gmail.com',
				'donationNumber' => '123456',
				'subject' => 'What is it you are doing?!',
				'category' => 'Other',
				'messageBody' => 'Just tell me'
			]
		);

		$this->assertResponseRedirects( '/page/Kontakt_Bestaetigung' );
	}

	public function testGivenInvalidRequest_validationFails(): void {
		$this->modifyConfiguration( [ 'skin' => 'laika' ] );
		$client = $this->createClient();

		$client->request(
			'POST',
			'/contact/get-in-touch',
			[
				'firstname' => 'Curious',
				'lastname' => 'Guy',
				'email' => 'no.email.format',
				'subject' => '',
				'messageBody' => ''
			]
		);

		$applicationVars = $this->getDataApplicationVars( $client->getCrawler() );

		$this->assertEquals( [
			'firstname' => 'Curious',
			'lastname' => 'Guy',
			'email' => 'no.email.format',
			'subject' => '',
			'messageBody' => '',
		], (array)$applicationVars->submitted_form_data );

		$this->assertEquals( [
			'subject' => 'field_required',
			'category' => 'field_required',
			'messageBody' => 'field_required',
			'email' => 'email_address_wrong_format',
		], (array)$applicationVars->errors );
	}

	public function testGivenGetRequest_formShownWithoutErrors(): void {
		$this->modifyConfiguration( [ 'skin' => 'laika' ] );
		$client = $this->createClient();

		$crawler = $client->request(
			'GET',
			'/contact/get-in-touch'
		);

		$applicationVars = $this->getDataApplicationVars( $client->getCrawler() );

		$this->assertStringContainsString( 'text/html', $client->getResponse()->headers->get( 'Content-Type' ) ?: '' );

		$this->assertArrayNotHasKey( 'errors', (array)$applicationVars );
	}

	public function testGivenRequestWithFilledHoneyPotValue_noEmailIsSentButResponseIsSuccessful(): void {
		$this->modifyConfiguration( [ 'skin' => 'laika' ] );
		$client = $this->createClient();

		$messenger = $this->createMock( Messenger::class );
		$messenger->expects( $this->never() )
			->method( 'sendMessageToUser' );

		$client->request(
			'POST',
			'/contact/get-in-touch',
			[
				'firstname' => 'I am a spammy',
				'lastname' => 'Spam Bot',
				'email' => 'no.email.format',
				'subject' => 'gibberish',
				'messageBody' => 'more gibberish 1234',
				'hPassword' => 'filled out invisible field with more gibberish'
			]
		);

		$this->assertEquals( 200, $client->getResponse()->getStatusCode() );
	}

	public function testOnException_errorPageIsRendered(): void {
		$this->modifyConfiguration( [ 'skin' => 'laika' ] );
		$client = $this->createClient();

		$messenger = $this->createStub( Messenger::class );
		$messenger
			->method( 'sendMessageToUser' )
			->willThrowException( new \RuntimeException( 'Something unexpected happened' ) );

		$this->getFactory()->setContactMessenger( $messenger );

		$client->request(
			'POST',
			'/contact/get-in-touch',
			[
				'firstname' => 'Some Other',
				'lastname' => 'Guy',
				'email' => 'someother@alltheguys.com',
				'donationNumber' => '123456',
				'subject' => 'Give me an error page',
				'category' => 'Other',
				'messageBody' => 'Let me see if I can raise an exception'
			]
		);

		$applicationVars = $this->getDataApplicationVars( $client->getCrawler() );

		$this->assertSame( 'Something unexpected happened', $applicationVars->message );
	}

	public function testGivenContactFormDisabled_redirectsToForm(): void {
		$this->modifyConfiguration( [ 'enable-contact-form' => false ] );
		$client = $this->createClient();
		$client->followRedirects( false );

		$client->request(
			'POST',
			'/contact/get-in-touch',
			[
				'firstname' => 'Curious',
				'lastname' => 'Guy',
				'email' => 'curious.guy@gmail.com',
				'donationNumber' => '123456',
				'subject' => 'What is it you are doing?!',
				'category' => 'Other',
				'messageBody' => 'Just tell me'
			]
		);

		// when the contact form is disabled, a simple message is shown instead;
		// if someone POSTs to the endpoint anyway, we redirect to a GET to the same endpoint,
		// whereupon they will see the message (via ShowContactFormController)
		$this->assertResponseRedirects( '/contact/get-in-touch' );
	}
}
