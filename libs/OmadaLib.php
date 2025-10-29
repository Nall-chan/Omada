<?php

declare(strict_types=1);

/**
 * OmadaLib
 * Enthält Klassen welche die API und Geräte Fähigkeiten abbilden.
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2024 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       1.0
 */

namespace Omada
{
    class HTTP
    {
        public const GET = 'GET';
        public const PUT = 'PUT';
        public const POST = 'POST';
        public const DELETE = 'DELETE';
    }

    class ApiUrl
    {
        /*   public const System = '/system';
           public const Devices = '/devices';
           public const Services = '/services';
           public const State = '/state';
           public const Rooms = '/rooms';
           public const Scenarios = '/scenarios';
           public const Trigger = '/triggers';
           public const Messages = '/messages';
           public const AutomationRules = '/automation/rules';
           public const Enabled = '/enabled';
           public const OpenWindows = '/doors-windows/openwindows';
           public const WaterAlarm = '/wateralarm';
           public const ActionMute = '/actions/mute';
         */
    }
}

namespace Omada\Api
{
    const ErrorCode = 'errorCode';
    const Message = 'msg';
    const Result = 'result';
    /*
    class Method
    {
        // Connection
        public const Handshake = 'handshake';
        public const Login = 'login_device';

        public const MultipleRequest = 'multipleRequest';

        // Get/Set Values
        public const GetDeviceInfo = 'get_device_info';
        public const SetDeviceInfo = 'set_device_info';

        // Get/Set Time
        public const GetDeviceTime = 'get_device_time';
        public const SetDeviceTime = 'set_device_time';

        // Get Energy Values
        public const GetCurrentPower = 'get_current_power';
        public const GetEnergyUsage = 'get_energy_usage';

        // not used (now)
        public const GetDeviceUsage = 'get_device_usage';
        public const SetLightingEffect = 'set_lighting_effect';

        // not working :(
        //public const Reboot = 'reboot';
        //public const SetRelayState = 'set_relay_state'; // 'state' => int
        //public const SetLedOff = 'set_led_off'; //array 'off'=>int
        //public const GetLightState = 'get_light_state';

        // Control Child
        public const GetChildDeviceList = 'get_child_device_list';
        public const GetChildDeviceComponentList = 'get_child_device_component_list';
        public const ControlChild = 'control_child';

        //get_child_device_component_list

        public const CountdownRule = 'add_countdown_rule'; // todo wie löschen?
    }

    class Param
    {
        public const Username = 'username';
        public const Password = 'password';
    }

    class Result
    {
        public const Nickname = 'nickname';
        public const Response = 'response';
        public const EncryptedKey = 'key';
        public const Ip = 'ip';
        public const Mac = 'mac';
        public const DeviceType = 'device_type';
        public const Type = 'type';
        public const DeviceModel = 'device_model';
        public const Model = 'model';
        public const DeviceID = 'device_id';
        public const MGT = 'mgt_encrypt_schm';
        public const Protocol = 'encrypt_type';
        public const ChildList = 'child_device_list';
        public const Position = 'position';
        public const SlotNumber = 'slot_number';
        public const ResponseData = 'responseData';
        public const Category = 'category';
    }
     */
    class Protocol
    {
        /*        public const Method = 'method';
                public const Params = 'params';
                private const ParamHandshakeKey = 'key';
                private const DiscoveryKey = 'rsa_key';
                private const requestTimeMils = 'requestTimeMils';
                private const TerminalUUID = 'terminalUUID';
         */
        public static $ErrorCodes = [
            0      => 'Success',
            -1001  => 'Invalid parameter',
            -1005	 => 'Operation forbidden',
            -44106 => 'The client id or client secret is invalid',
            -44107 => 'The response type is invalid',
            -44108	=> 'The CSRF token is invalid',
            -44109	=> 'The session id is invalid',
            -44110	=> 'The auth code has expired',
            -44111	=> 'The grant type is invalid',
            -44112	=> 'The access token has expired. Please re-initiate the refreshToken process to obtain the access token.',
            -44113	=> 'The access token is Invalid',
            -44114	=> 'The refresh token has expired. Please re-initiate the authentication process to obtain the refresh token.',
            -44116	=> 'Open API authorized failed, please check whether the input parameters are legal.',
            -44118	=> 'This interface only supports the authorization code mode, not the client credentials mode.'
        ];
        /*
                public static function BuildHandshakeRequest(string $publicKey): string
                {
                    return json_encode([
                        self::Method=> Method::Handshake,
                        self::Params=> [
                            self::ParamHandshakeKey          => mb_convert_encoding($publicKey, 'ISO-8859-1', 'UTF-8')
                        ],
                        self::requestTimeMils => 0

                    ]);
                }

                public static function BuildRequest(string $Method, string $TerminalUUID = '', array $Params = []): array
                {
                    $Request = [
                        self::Method          => $Method,
                        self::requestTimeMils => 0 //(round(time() * 1000))
                    ];
                    if ($TerminalUUID) {
                        $Request[self::TerminalUUID] = $TerminalUUID;
                    }
                    if (count($Params)) {
                        $Request[self::Params] = $Params;
                        //$Request[self::requestTimeMils] = 0;
                    }

                    return $Request;
                }

                public static function BuildDiscoveryRequest(string $publicKey): string
                {
                    return json_encode([
                        self::Params=> [
                            self::DiscoveryKey=> mb_convert_encoding($publicKey, 'ISO-8859-1', 'UTF-8')
                        ]
                    ]);
                }
         */
    }
}

namespace Omada
{
    class GUID
    {
        public const IO = '{8A16DB7A-4364-BD9F-6655-C9D50E243F30}';
        public const Configurator = '{5C9AA2D9-28F0-D21E-C9DF-E3FCF7F07A6E}';
        public const DeviceAP = '{B2DEEBE5-6C9A-0670-D140-FCE85057B1C2}';
        public const DeviceSwitch = '{DCC8CDD7-7DB3-4901-A220-887CD79A33C4}';
        public const DeviceSwitchEs = '{2E8E4A0D-8A60-4D85-8C92-1F34A611BFEC}';
        public const DeviceClients = '{22C955CC-6574-4837-9689-875E2DC0DB8E}';
        public const SendToChild = '{1454367C-E0FB-EB0C-40C3-58E56BE65449}';
        public const SendToIO = '{493E30A2-019A-B3BA-2642-083F773B8E56}';
    }
}

namespace Omada\IO
{
    class Property
    {
        public const Open = 'Open';
        public const Host = 'Host';
        public const OmadaId = 'OmadaId';
        public const ClientId = 'ClientId';
        public const ClientSecret = 'ClientSecret';
    }

    class Attribute
    {
        public const AccessToken = 'accessToken';
        public const RefreshToken = 'refreshToken';
        public const TokenExpires = 'TokenExpires';
    }

    class Timer
    {
        public const RefreshToken = 'RefreshToken';
    }
}

namespace Omada\Clients
{
    class Property
    {
        public const SiteId = 'SiteId';
        public const UpdateInterval = 'Interval';
    }

    class Attribute
    {
                public const LockedStateVariables = 'LockedStateVariables';
    }

    class Timer
    {
        public const UpdateInfo = 'UpdateInfo';
    }
}

namespace Omada\Device
{
    class Property
    {
        public const SiteId = 'SiteId';
        public const MAC = 'MAC';
        public const UpdateInterval = 'Interval';
    }

    class Attribute
    {

    }

    class Timer
    {
        public const UpdateInfo = 'UpdateInfo';
    }
}
