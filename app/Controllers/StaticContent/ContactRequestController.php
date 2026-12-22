<?php

namespace WMDE\Fundraising\Frontend\App\Controllers\StaticContent;

use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WMDE\Fundraising\Frontend\Factories\FunFunFactory;
use WMDE\Fundraising\Frontend\UseCases\GetInTouch\GetInTouchRequest;

class ContactRequestController {

	public function index( FunFunFactory $ffFactory, Request $request ): Response {
		$contactFormRequest = new GetInTouchRequest(
			$request->request->get( 'firstname', '' ),
			$request->request->get( 'lastname', '' ),
			$request->request->get( 'email', '' ),
			$request->request->get( 'donationNumber', '' ),
			$request->request->get( 'subject', '' ),
			$request->request->get( 'category', '' ),
			$request->request->get( 'cancellationReason', '' ),
			$request->request->get( 'messageBody', '' ),
			$request->request->get( 'hPassword', '' )
		);

		if ( $contactFormRequest->isHoneyPotFilled() ) {
			$ffFactory->getLogger()->log(
				level: LogLevel::NOTICE,
				message: "The honeypot field got filled and submitted."
			);
			return new Response( "ok" );
		}

		$contactFormUseCase = $ffFactory->newGetInTouchUseCase();
		if ( $contactFormUseCase === null ) {
			return new RedirectResponse(
				$ffFactory->getUrlGenerator()->generateRelativeUrl( 'contact' )
			);
		}

		$contactFormResponse = $contactFormUseCase->processContactRequest( $contactFormRequest );
		if ( $contactFormResponse->isSuccessful() ) {
			return new RedirectResponse(
				$ffFactory->getUrlGenerator()->generateRelativeUrl( 'page', [ 'pageName' => 'Kontakt_Bestaetigung' ] )
			);
		}

		return new Response( $ffFactory->newGetInTouchHtmlPresenter()->present(
			$contactFormResponse,
			$request->request->all()
		) );
	}
}
