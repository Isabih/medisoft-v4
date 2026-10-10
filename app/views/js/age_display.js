/**
 * Shared age formatter - DISPLAY ONLY.
 *
 *   1 year and over ..... "17"        (bare number, unchanged from before)
 *   under 1 year ........ "7 months"
 *   under 1 month ....... "12 days"
 *
 * Never feed the result into parseFloat or any numeric comparison. Under a
 * year it returns a string like "7 months", and parseFloat("7 months") is 7,
 * which would treat a seven-month-old as a seven-year-old. The whole-year
 * numbers behind clinical decisions - PCIME service routing in
 * list_patient.js and registration.js, MUAC malnutrition cutoffs in
 * triage.php - must keep coming from the numeric `age` field. This function
 * never replaces it; it sits alongside it.
 *
 * @param {string} birthDate      patients.age - the column stores a date,
 *                                despite the name.
 * @param {number|string} fallbackYears  whole-year age to fall back on when
 *                                birthDate is missing or unparseable, so no
 *                                existing screen regresses.
 * @returns {string}
 */
(function () {
  function plural(n, unit) {
    return n + " " + unit + (n === 1 ? "" : "s");
  }

  window.formatAgeDisplay = function (birthDate, fallbackYears) {
    var fallback =
      fallbackYears === null || fallbackYears === undefined || fallbackYears === ""
        ? "-"
        : String(fallbackYears);

    if (!birthDate) return fallback;

    // Parsed field by field rather than with new Date(string): a bare
    // "2009-03-15" is parsed as UTC midnight, and this clinic runs at UTC+2,
    // so the plain parse lands on the previous local day and can shift a
    // newborn's age by one.
    var m = String(birthDate).trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (!m) return fallback;

    var birth = new Date(+m[1], +m[2] - 1, +m[3]);
    if (isNaN(birth.getTime())) return fallback;

    var n = new Date();
    var now = new Date(n.getFullYear(), n.getMonth(), n.getDate());
    if (birth > now) return fallback;

    var years = now.getFullYear() - birth.getFullYear();
    var months = now.getMonth() - birth.getMonth();
    var days = now.getDate() - birth.getDate();

    if (days < 0) {
      months--;
      // number of days in the month that has just ended
      days += new Date(now.getFullYear(), now.getMonth(), 0).getDate();
    }
    if (months < 0) {
      years--;
      months += 12;
    }

    if (years >= 1) return String(years);
    if (months >= 1) return plural(months, "month");
    return plural(days, "day");
  };
})();
