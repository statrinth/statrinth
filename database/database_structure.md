## 4 tables (projects, versions, statistics, metadata). 

# Projects (projects) 

- Modrinth project ID -     project_id CHAR(8) PRIMARY KEY - project id always has 8 chars ex: P7dR8mSH, AANobbMI, io6m5BJZ
- Project name -            project_name VARCHAR(64) - max 64 chars ex: Fabric API
- Project slug -            project_slug VARCHAR(64) - for URL (*can be different from project name) slug ex: (fabric-api) - slug use: https://modrinth.com/mod/fabric-api Regex: ^[\\w!@$()`.+,"\\-']{3,64}$
- Description (short) -     summary VARCHAR(256) - max 256 chars
- *Project type -           DNE - max 12 chars [mod/modpack/resourcepack/shader] We ONLY care about mods, so filter out search results and only store mods. This data is irrelevant to store.
- Current total downloads - downloads UNSIGNED INT - self explanitory
- Last indexed timestamp -  last_indexed TIMESTAMP - ISO-8601 (YYYY-MM-DD Hr:Min:Sec:Ms 2022-09-27 18:00:00.000)

# Versions (versions) 

- Modrinth version ID 🔑 -          version_id
- Project ID 🔗 -                   project_id
- Version name -                    version_name
- *Minecraft version or versions -   game_version VARCHAR(32) - api lists it as game_versions in an array - use the last version listed in the array.
- Loader information -              loader - I don't think this matters since there is no way to filter out the downloads per version. For instance, loader could be {"fabric", "forge", "neoforge"} but we have no idea the downloads for each indevidual loader.
- Release date -                    release_date
- Version type -                    version_type - [release/beta/alpha]

# Download statistics (statistics) 

- Project ID 🔗 -
- Minecraft version 🔗 - 
- Download count -
- Recorded date -
- Data source -
- Timestamp of collection -

# Indexing metadata (metadata) 

- Indexing status -
- Last successful update -
- Last failed update -
- Error message -
- Retry information -