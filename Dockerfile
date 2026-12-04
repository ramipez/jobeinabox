FROM trampgeek/jobeinabox:latest

# Install GHC (modern Haskell compiler) and Hugs 98 (Sep 2006).
# Hugs is no longer in Ubuntu 26.04, so we pull it from Ubuntu 22.04 Jammy universe,
# where it was last packaged (98.200609.21-6, same Sep 2006 release, pre-built 64-bit).
RUN echo "deb [trusted=yes] http://archive.ubuntu.com/ubuntu jammy universe" \
        > /etc/apt/sources.list.d/jammy-universe.list \
    && apt-get update -qq \
    && apt-get install -y --no-install-recommends ghc swi-prolog \
    && apt-get install -y --no-install-recommends -t jammy hugs \
    && rm /etc/apt/sources.list.d/jammy-universe.list \
    && apt-get update -qq \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Pharo 10 (headless VM + image) into /opt/pharo.
# The get.pharo.org script downloads the 64-bit VM, the image, and the sources file.
# Keep Pharo10.0-64bit-28169ae.sources (38 MB) — SourceFileArray startUp: looks for
# it next to the image; without it, MorphicUIManager inform: deadlocks headless mode.
# PharoTask::compile() symlinks it into each run's workdir at runtime.
# Remove the generic Pharo.sources symlink (redundant, the specific-named file is used).
# chmod o+rX makes the whole tree readable by the Jobe sandbox users.
RUN apt-get update -qq \
    && apt-get install -y --no-install-recommends wget ca-certificates unzip \
    && mkdir -p /opt/pharo \
    && cd /opt/pharo \
    && wget -qO- https://get.pharo.org/64/100+vm | bash \
    && rm -f Pharo.sources \
    && chmod -R o+rX /opt/pharo \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Add Haskell (GHC), Hugs 98, Prolog, and Pharo task files to the Jobe Libraries directory.
# The find command locates the Libraries dir dynamically so this Dockerfile
# remains correct regardless of where jobeinabox installs Jobe.
COPY HaskellTask.php /tmp/HaskellTask.php
COPY HugsTask.php   /tmp/HugsTask.php
COPY PrologTask.php /tmp/PrologTask.php
COPY PharoTask.php  /tmp/PharoTask.php

RUN JOBE_LIBS=$(find /var /home /srv 2>/dev/null \
        -name "LanguageTask.php" -path "*/Libraries/*" \
        | head -1 | xargs -r dirname) \
    && echo "Installing language tasks into: $JOBE_LIBS" \
    && cp /tmp/HaskellTask.php "$JOBE_LIBS/HaskellTask.php" \
    && cp /tmp/HugsTask.php   "$JOBE_LIBS/HugsTask.php" \
    && cp /tmp/PrologTask.php "$JOBE_LIBS/PrologTask.php" \
    && cp /tmp/PharoTask.php  "$JOBE_LIBS/PharoTask.php" \
    && rm /tmp/HaskellTask.php /tmp/HugsTask.php /tmp/PrologTask.php /tmp/PharoTask.php \
    && mkdir -p /var/www/.config && chown www-data:www-data /var/www/.config
