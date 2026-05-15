<?php
namespace App\Service;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

class LangGet
{
    private const config = [
        25 => [
            "project_id"=>25,
            "name"=>"HORSE_LANDING",
            "email"=>'cpiusz@interia.pl',
            "pass"=>'M5EJfty5',
            "postfix"=>"",
        ]
    ];
    private const url = 'http://lang.tlfactory.ovh/getall/';

    private Client $client;
    private Filesystem $filesystem;
    private array $requestOptions = [];
    private string $projectDir;
    private string $lang;

    public function __construct(string $projectDir)
    {
        $this->projectDir = $projectDir;
    }

    public function configure(int $projectId, string $lang)
    {
        $this->filesystem = new Filesystem();
        $this->client = new Client([
            'base_uri' => self::url,
            'auth'=>["lang", "langforge"]
        ]);
        $this->lang = $lang;
        $this->requestOptions = [
            RequestOptions::FORM_PARAMS => $this->takeConfig($projectId, $lang),
        ];
    }

    /**
     * @throws Exception
     * @throws GuzzleException
     */
    public function takeLangs()
    {
        if (!($this->client instanceof Client)) {
            throw new Exception("Need to configure before take langs!");
        }

        $response = $this->client->request(
            method: "POST",options: $this->requestOptions
        );
        $gorupLangs = $this->groupLangs(json_decode((string)$response->getBody(),true));
//        print_r($gorupLangs);
        if ($gorupLangs){
            $this->filesystem->dumpFile($this->projectDir."/translations/main.{$this->lang}.php", $this->makeFileFromArr($gorupLangs));
        }

    }

    private function groupLangs(array $langs) : ?array
    {
        if (!isset($langs) || count($langs) === 0) {
            return null;
        }
        $groups=[];
        foreach ($langs as $key => $lang) {
            $tmp = explode('_', $key, 2);
            if ($key == $lang) {
                if (!isset($groups[$tmp[0]][$tmp[1]])) {
                    $groups[$tmp[0]][$tmp[1]] = "";
                }

            } else {
                $groups[$tmp[0]][$tmp[1]] = str_replace("<br>", "\n", $lang);
            }
        }

        return $groups;
    }

    private function makeFileFromArr(array $arr) : string
    {
        $tmp = "<?php\n";
        $tmp .= "return [\n";
        foreach ($arr as $key => $value) {
            $tmp .= "\t\"$key\" => [\n";
//            $tmp .= "\t";
            foreach ($value as $k => $v) {
                $v = addcslashes($v,'"');
                $tmp .= "\t\t\"$k\" => \"$v\",\n";
            }
            $tmp .= "\t],\n";
        }
        $tmp .= "];";
        return $tmp;
    }

    private function takeConfig(int $project_id, string $lang): array
    {
        if (!isset(self::config[$project_id])) {
            return [];
        }
        $config = self::config[$project_id];
        return [
            "project_id"	=> $project_id,
            "lan"			=> strtoupper($lang),
            "ajax"			=> 1,
            "log_email"		=> $config['email'],
            "log_pass"		=> $config['pass']
        ];
    }
}