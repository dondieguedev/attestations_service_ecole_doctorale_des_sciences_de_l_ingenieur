<!doctype html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Activation de votre compte ED-SDI</title>
    <style type="text/css">
        body { margin: 0; padding: 0; background-color: #f4f7f2; }
        img { border: 0; display: block; }
        a { color: #388E24; }
        @media only screen and (max-width: 620px) {
            .wrapper { width: 100% !important; }
            .content-cell { padding: 24px 20px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f4f7f2; font-family:Arial, Helvetica, sans-serif; color:#1f2937; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f7f2;">
    <tr>
        <td align="center" style="padding:32px 12px;">

            <table role="presentation" class="wrapper" width="600" cellspacing="0" cellpadding="0" border="0"
                   style="width:100%; max-width:600px; background:#ffffff; border:1px solid #dfe8dc; border-radius:8px; overflow:hidden;">

                {{-- En-tete verte --}}
                <tr>
                    <td style="padding:24px 32px; background-color:#2E8B22;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                            <tr>
                                <td width="68" valign="middle">
                                    {{-- URL absolue avec APP_URL en prod --}}
                                    <img src="{{ rtrim(config('app.url'), '/') }}/logo-edsi.png"
                                         alt="ED-SDI"
                                         width="56" height="56"
                                         style="display:block; width:56px; height:56px; border-radius:6px; background:#ffffff; padding:4px;">
                                </td>
                                <td valign="middle" style="padding-left:14px; color:#ffffff;">
                                    <div style="font-size:11px; font-weight:bold; text-transform:uppercase; opacity:.8; margin-bottom:4px;">
                                        Universite d'Abomey-Calavi
                                    </div>
                                    <div style="font-size:15px; font-weight:bold; line-height:20px;">
                                        Ecole Doctorale des Sciences de l'Ingenieur
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Corps --}}
                <tr>
                    <td class="content-cell" style="padding:32px 32px 28px;">

                        <p style="margin:0 0 6px; color:#388E24; font-size:12px; font-weight:bold; text-transform:uppercase; letter-spacing:1px;">
                            Attestation Service
                        </p>
                        <h1 style="margin:0 0 20px; color:#111827; font-size:22px; line-height:30px; font-weight:bold;">
                            Activation de votre compte
                        </h1>

                        <p style="margin:0 0 14px; font-size:15px; line-height:24px;">
                            Bonjour <strong>{{ $name }}</strong>,
                        </p>
                        <p style="margin:0 0 20px; font-size:15px; line-height:24px;">
                            Un administrateur vous a attribue le role <strong>{{ $role }}</strong>
                            sur la plateforme Attestation Service de l'ED-SDI.
                        </p>

                        {{-- Code --}}
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                               style="margin:24px 0; background:#f4f7f2; border:1px solid #dfe8dc; border-radius:6px;">
                            <tr>
                                <td align="center" style="padding:22px 16px;">
                                    <div style="margin-bottom:8px; color:#4b5563; font-size:13px; font-weight:bold;">
                                        Votre code d'activation
                                    </div>
                                    <div style="color:#2E8B22; font-size:28px; line-height:36px; font-weight:bold; letter-spacing:4px;">
                                        {{ $code }}
                                    </div>
                                </td>
                            </tr>
                        </table>

                        {{-- Bouton --}}
                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 20px;">
                            <tr>
                                <td align="center" style="border-radius:6px; background-color:#388E24;">
                                    <a href="{{ $activationUrl }}"
                                       style="display:inline-block; padding:14px 28px; color:#ffffff; font-size:15px; font-weight:bold; text-decoration:none; border-radius:6px; background-color:#388E24;">
                                        Activer mon compte
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0; color:#6b7280; font-size:13px; line-height:20px;">
                            Ce code expire dans <strong>48 heures</strong>.<br>
                            Si vous n'avez pas demande cette activation, ignorez ce message.
                        </p>

                    </td>
                </tr>

                {{-- Pied de page --}}
                <tr>
                    <td style="padding:16px 32px; background:#f9fbf8; border-top:1px solid #edf1eb;">
                        <p style="margin:0; color:#9ca3af; font-size:12px; line-height:18px;">
                            Universite d'Abomey-Calavi &mdash; Ecole Doctorale des Sciences de l'Ingenieur<br>
                            Benin &bull; <a href="{{ rtrim(config('app.url'), '/') }}" style="color:#9ca3af;">{{ config('app.url') }}</a>
                        </p>
                    </td>
                </tr>

            </table>

            {{-- Note anti-spam --}}
            <p style="margin:16px 0 0; color:#9ca3af; font-size:11px; text-align:center;">
                Vous recevez cet email car votre adresse a ete enregistree sur la plateforme ED-SDI.
            </p>

        </td>
    </tr>
</table>

</body>
</html>
