<?php

declare( strict_types = 1 );

namespace WMDE\Fundraising\Frontend\UseCases\GetInTouch;

use WMDE\EmailAddress\EmailAddress;
use WMDE\Fundraising\Frontend\Infrastructure\Mail\GetInTouchMailerInterface;
use WMDE\Fundraising\Frontend\Infrastructure\Mail\OperatorMailer;
use WMDE\Fundraising\Frontend\Validation\GetInTouchValidator;
use WMDE\FunValidators\ValidationResponse;

class GetInTouchUseCase {
	public function __construct(
		private readonly GetInTouchValidator $validator,
		private readonly OperatorMailer $operatorMailer,
		private readonly GetInTouchMailerInterface $userMailer
	) {
	}

	public function processContactRequest( GetInTouchRequest $request ): ValidationResponse {
		if ( $request->isHoneyPotFilled() ) {
			throw new \DomainException( "GetInTouchRequests with filled out honeypot field (filled by bots) should not be processed." );
		}

		$validationResult = $this->validator->validate( $request );

		if ( $validationResult->hasViolations() ) {
			return ValidationResponse::newFailureResponse( $validationResult->getViolations() );
		}

		$this->sendContactRequestToOperator( $request );
		$this->sendNotificationToUser( $request );

		return ValidationResponse::newSuccessResponse();
	}

	private function sendContactRequestToOperator( GetInTouchRequest $request ): void {
		$this->operatorMailer->sendMailToOperator(
			new EmailAddress( $request->getEmailAddress() ),
			$this->getSubject( $request ),
			$this->getTemplateParams( $request )
		);
	}

	private function sendNotificationToUser( GetInTouchRequest $request ): void {
		// We don't send any template input here to avoid misusing the form for spam.
		// The user just gets a "We received your inquiry and will contact you shortly" message
		$this->userMailer->sendMail( new EmailAddress( $request->getEmailAddress() ) );
	}

	/**
	 * @return array<string, string>
	 */
	private function getTemplateParams( GetInTouchRequest $request ): array {
		return [
			'firstName' => $request->getFirstName(),
			'lastName' => $request->getLastName(),
			'emailAddress' => $request->getEmailAddress(),
			'donationNumber' => $request->getDonationNumber(),
			'subject' => $this->getSubject( $request ),
			'category' => $request->getCategory(),
			'cancellationReason' => $request->getCancellationReason(),
			'message' => $request->getMessageBody()
		];
	}

	private function getSubject( GetInTouchRequest $request ): string {
		$reason = $request->getCancellationReason();
		if ( $reason ) {
			return $request->getCategory() . ': ' . $reason;
		}
		return $request->getSubject();
	}

}
