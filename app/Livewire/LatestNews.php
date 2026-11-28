<?php

namespace App\Livewire;

use GuzzleHttp\Client;
use Livewire\Component;
use App\Services\HttpService;
use Illuminate\Support\Facades\Auth;

class LatestNews extends Component
{
    public $selectedApi;
    public $news;
    protected $httpService;

    // Mappa chiave -> URL vero. L'utente NON può modificarla.
    protected $allowedApis = [
        'italia' => 'https://newsapi.org/v2/top-headlines?country=it&apiKey=LA_TUA_KEY',
        'usa' => 'https://newsapi.org/v2/top-headlines?country=us&apiKey=LA_TUA_KEY',
    ];

    public function __construct()
    {
        $this->httpService = app(HttpService::class);
    }

    public function fetchNews()
    {
        // Validazione input: se la chiave non è in lista, blocca
        if (!isset($this->allowedApis[$this->selectedApi])) {
            $this->news = 'Selezione non valida';
            return;
        }

        $url = $this->allowedApis[$this->selectedApi];
        $this->news = json_decode($this->httpService->getRequest($url), true);
    }

    public function render()
    {
        return view('livewire.latest-news');
    }
}
