<?php

return <<<HTML
<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;width:100%;">
	<tr>
		<td style="padding-top:16px;">
			<img src="{$bannerUrl}" width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;" alt="">
		</td>
	</tr>
</table>
<table role="presentation" class="main" border="0" cellpadding="0" cellspacing="0" style="border-collapse:separate;width:100%;background:#ffffff;border-radius:3px;min-height:450px;">
	<tr>
		<td class="wrapper" style="font-family:sans-serif;font-size:14px;vertical-align:top;padding:32px 0;">
			<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
				<tr>
					<td style="padding:0 24px;">
						<p style="font-weight:bold;margin:0 0 16px;">{$hello} {$displayName},</p>
						<p style="margin:0 0 16px;">{$introduction}</p>
						<a href="https://www.magentacloud.de/" target="_blank" style="display:inline-block;color:#ffffff;background-color:#e20074;border:1px solid #e20074;border-radius:8px;text-decoration:none;font-size:12px;font-weight:bold;padding:12px 24px;">{$openMagentaCloud}</a>
						<p style="margin:32px 0 24px;">{$description}</p>
					</td>
				</tr>
			</table>

			<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
				<tr style="background-color:#f1f1f1;">
					<td style="padding:32px 12px 24px 24px;width:50%;vertical-align:top;">
						<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
							<tr>
								<td width="56" style="width:56px;vertical-align:top;">
									<img src="{$mobileImageUrl}" width="48" style="display:block;width:48px;height:auto;border:0;" alt="">
								</td>
								<td style="vertical-align:top;padding-top:2px;">
									<span style="font-size:16px;">{$softwareApps}:</span><br>
									<a style="font-size:12px;text-decoration:none;color:#e20074;" href="https://cloud.telekom-dienste.de/software-apps">magentacloud.de/software-apps</a>
								</td>
							</tr>
						</table>
					</td>
					<td style="padding:32px 24px 24px 12px;width:50%;vertical-align:top;">
						<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
							<tr>
								<td width="56" style="width:56px;vertical-align:top;">
									<img src="{$computerImageUrl}" width="48" style="display:block;width:48px;height:auto;border:0;" alt="">
								</td>
								<td style="vertical-align:top;padding-top:2px;">
									<span style="font-size:16px;">{$onlineInformation}:</span><br>
									<a style="font-size:12px;text-decoration:none;color:#e20074;" href="https://www.telekom.de/magentacloud">telekom.de/magentacloud</a>
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>

			<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
				<tr>
					<td style="padding:24px 24px 96px;">
						<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
							<tr>
								<td style="font-family:sans-serif;font-size:14px;vertical-align:top;padding-right:12px;width:55%;">
									<strong>{$advantages}:</strong>

									<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;">
										<tr>
											<td colspan="2" height="16" style="height:16px;font-size:0;line-height:0;">&nbsp;</td>
										</tr>
										<tr>
											<td width="32" style="width:32px;vertical-align:top;padding-bottom:8px;">
												<img src="{$checkmarkUrl}" width="24" style="display:block;width:24px;height:auto;border:0;" alt="">
											</td>
											<td style="vertical-align:top;padding-bottom:8px;font-size:14px;line-height:20px;">
												{$keepMemoriesSafe}
											</td>
										</tr>
										<tr>
											<td width="32" style="width:32px;vertical-align:top;padding-bottom:8px;">
												<img src="{$checkmarkUrl}" width="24" style="display:block;width:24px;height:auto;border:0;" alt="">
											</td>
											<td style="vertical-align:top;padding-bottom:8px;font-size:14px;line-height:20px;">
												{$shareMoments}
											</td>
										</tr>
										<tr>
											<td width="32" style="width:32px;vertical-align:top;padding-bottom:8px;">
												<img src="{$checkmarkUrl}" width="24" style="display:block;width:24px;height:auto;border:0;" alt="">
											</td>
											<td style="vertical-align:top;padding-bottom:8px;font-size:14px;line-height:20px;">
												{$keepOverview}
											</td>
										</tr>
										<tr>
											<td width="32" style="width:32px;vertical-align:top;">
												<img src="{$checkmarkUrl}" width="24" style="display:block;width:24px;height:auto;border:0;" alt="">
											</td>
											<td style="vertical-align:top;font-size:14px;line-height:20px;">
												{$expandMemory}
											</td>
										</tr>
										<tr>
											<td colspan="2" height="32" style="height:32px;font-size:0;line-height:0;">&nbsp;</td>
										</tr>
									</table>

									<p style="margin:0;">{$information}</p>
									<a href="https://www.telekom.de/magentacloud" style="text-decoration:none;color:#e20074;">www.telekom.de/magentacloud</a>
									<p>{$yourTelekom}</p>
								</td>
								<td style="text-align:center;vertical-align:top;padding-left:12px;width:45%;">
									<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width:100%;background-color:#f1f1f1;">
										<tr>
											<td style="text-align:center;padding:24px;">
												<div style="font-weight:bold;">
													<span style="font-size:40px;">100 GB</span>
												</div>
												<span style="font-weight:bold;font-size:12px;">MagentaCLOUD M</span>
												<p style="font-size:10px;margin:8px 0 16px;text-align:left;">{$upgradeText}<br>{$minimumContract}</p>
												<span style="display:inline-block;font-size:20px;margin:16px 0;">{$only} <strong>1,95 €</strong> {$monthly}</span><br>
												<a href="https://cloud.telekom-dienste.de/tarife" target="_blank" style="display:inline-block;color:#ffffff;background-color:#e20074;border:1px solid #e20074;border-radius:8px;text-decoration:none;font-size:12px;font-weight:bold;padding:12px 24px;">{$orderNow}</a>
											</td>
										</tr>
									</table>
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
HTML;
