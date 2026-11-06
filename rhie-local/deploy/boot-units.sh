#!/usr/bin/env bash
# Print the systemd unit names that should start when the computer turns on.
# Reads rhie-local/config/boot-services.txt and, if present,
# rhie-local/config/boot-services.local.txt. One name per line. # starts a comment.
rhie_boot_unit_names() {
  local config_dir="$1"
  local file line
  for file in "${config_dir}/boot-services.txt" "${config_dir}/boot-services.local.txt"; do
    [[ -f "${file}" ]] || continue
    while IFS= read -r line || [[ -n "${line}" ]]; do
      line="${line%%#*}"
      line="${line//[[:space:]]/}"
      [[ -z "${line}" ]] && continue
      printf '%s\n' "${line}"
    done < "${file}"
  done | awk '!seen[$0]++'
}
