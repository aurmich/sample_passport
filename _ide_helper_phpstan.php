<?php

namespace Illuminate\Contracts\Auth {

    use App\Models\Client;

    interface StatefulGuard
    {
        /**
         * Get the currently authenticated client.
         *
         * @return Client|null
         */
        public function client();
    }
}
