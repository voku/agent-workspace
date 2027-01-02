import json, sys
t = sys.stdin.read()
try: d = json.loads(t)
except ValueError: print(t[-600:]); sys.exit()
print("   state:", d.get("state"), "| next:", d.get("next_action_kind"), "| waits for:", (d.get("verification") or {}).get("gate"))
