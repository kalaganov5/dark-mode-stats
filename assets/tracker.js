/**
 * Dark Mode Stats: reports which color scheme the visitor's browser prefers.
 * One browser is counted at most once a day.
 */
(function () {
	'use strict';

	var endpoint = window.darkModeStatsEndpoint;
	if (!endpoint || !window.matchMedia || !navigator.sendBeacon) {
		return;
	}

	var key = 'darkModeStatsDay';
	var now = new Date();
	var today = now.getFullYear() + '-' + (now.getMonth() + 1) + '-' + now.getDate();

	try {
		if (localStorage.getItem(key) === today) {
			return;
		}
		localStorage.setItem(key, today);
	} catch (e) {
		// Without localStorage a repeat visit can't be told apart; skip rather than overcount.
		return;
	}

	var scheme = 'none';
	if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
		scheme = 'dark';
	} else if (window.matchMedia('(prefers-color-scheme: light)').matches) {
		scheme = 'light';
	}

	navigator.sendBeacon(endpoint, new URLSearchParams({ scheme: scheme }));
})();
