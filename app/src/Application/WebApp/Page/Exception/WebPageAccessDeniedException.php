<?php

namespace App\Application\WebApp\Page\Exception;

use App\Application\WebApp\Page\Enum\WebPageDenyBehavior;

final class WebPageAccessDeniedException extends \RuntimeException
{
    public function __construct(
        private WebPageDenyBehavior $denyBehavior,
        string $message = '',
        ?\Throwable $previous = null
    ) {
        
        $message = $message !== '' ? $message : match($this->denyBehavior){
            WebPageDenyBehavior::NotFound => 'Not found',
            WebPageDenyBehavior::Forbidden => 'Access denied',
        };
        

        parent::__construct($message, 0, $previous);
    }

    public function getDenyBehavior(): WebPageDenyBehavior
    {
        return $this->denyBehavior;
    }
}
