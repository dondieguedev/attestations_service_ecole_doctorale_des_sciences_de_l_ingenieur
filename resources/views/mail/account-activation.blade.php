<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activation du compte ED-SDI</title>
</head>
<body style="margin:0; padding:24px 12px; background:#f4f7f2; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%; max-width:600px; border-collapse:collapse; background:#ffffff; border:1px solid #dfe8dc;">
                    <tr>
                        <td style="padding:24px 32px; background:#2E8B22;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td width="72" valign="middle">
                                        <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" width="64" height="64" style="display:block; width:64px; height:64px; object-fit:contain; background:#ffffff; border-radius:6px;">
                                    </td>
                                    <td valign="middle" style="padding-left:14px; color:#ffffff;">
                                        <div style="font-size:12px; font-weight:bold; text-transform:uppercase; opacity:.8;">Université d’Abome-Calavi</div>
                                        <div style="margin-top:5px; font-size:16px; font-weight:bold; line-height:22px;">Ecole Doctorale des Sciences de l’Ingénieur</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:34px 32px 28px;">
                            <p style="margin:0 0 8px; color:#388E24; font-size:13px; font-weight:bold; text-transform:uppercase;">Attestation Service</p>
                            <h1 style="margin:0 0 18px; color:#111827; font-size:26px; line-height:34px;">Activation de votre compte</h1>
                            <p style="margin:0 0 16px; font-size:15px; line-height:24px;">Bonjour <strong>{{ $name }}</strong>,</p>
                            <p style="margin:0 0 20px; font-size:15px; line-height:24px;">Un administrateur vous a attribué le rôle <strong>{{ $role }}</strong> sur la plateforme Attestation Service.</p>

                            <div style="margin:24px 0; padding:22px 16px; background:#f4f7f2; border:1px solid #dfe8dc; text-align:center;">
                                <div style="margin-bottom:8px; color:#4b5563; font-size:13px; font-weight:bold;">Votre code d’activation</div>
                                <div style="color:#2E8B22; font-size:24px; line-height:32px; font-weight:bold; letter-spacing:2px;">{{ $code }}</div>
                            </div>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:26px auto 20px;">
                                <tr>
                                    <td align="center" style="border-radius:6px; background:#388E24;">
                                        <a href="{{ $activationUrl }}" style="display:inline-block; padding:14px 24px; color:#ffffff; font-size:15px; font-weight:bold; text-decoration:none;">Activer mon compte</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:18px 0 0; color:#4b5563; font-size:13px; line-height:21px;">Ce code expire dans <strong>48 heures</strong>. Ne le partagez avec personne.</p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 32px; background:#f9fbf8; border-top:1px solid #edf1eb; color:#6b7280; font-size:12px; line-height:18px;">
                            Université d’Abome-Calavi<br>
                            Ecole Doctorale des Sciences de l’Ingénieur
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
