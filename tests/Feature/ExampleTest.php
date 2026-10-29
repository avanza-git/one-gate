<?php

it('redirects the home page to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});
