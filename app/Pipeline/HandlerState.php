<?php

namespace App\Pipeline;

class HandlerState
{
	const CONTINUE = 'continue';
	const QUIT = 'quit';
	const SKIP_TO_DISPATCH = 'skip_to_dispatch';
}
